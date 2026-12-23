<?php

declare(strict_types=1);

// Cuts from what openapi-generator writes its checks of what a call is given and of what a model
// holds, which the API makes itself and answers in its own words: a limit, a pattern, an
// enum, and a missing body, header or member. Three checks stay. A call refuses, in the SDK's words,
// a path's id whose segment would be empty, "." or "..", which would ask another route, curl
// squashing a dot segment as it sends; a model reaches each of its members by its name, by its
// constructor's array, as an offset and as a property, a member by reference, and refuses, in the
// SDK's words, a name that is none of them, as templates/model_generic.mustache has it, since a value
// given or written into by it would be left out of the request, and a read or an unset by it would
// reach no member, with no word; and a model's list of what is wrong with it keeps its required
// members alone, which Answer.php holds every answer to. A required member whose schema holds null
// is one that must come, as null or a value: the generator's check refuses its null, which the API
// sends, so it is written to refuse the member only where it didn't come, which ObjectSerializer.php
// tells as scripts/generate.sh has it; and what the model interface and each model say the two
// methods do is what they now do. scripts/generate.sh runs this over the class of calls, the model
// interface and the models:
//
//     php scripts/checks.php <placeholders> <nullable> <api> <interface> <model>...
//
// where <placeholders> is how many the paths of the document's operations hold, and <nullable> the
// names of the required members whose schema in the document holds null, each with how many schemas
// hold it so, as name:count, joined by commas. It writes nothing where a check isn't one it knows,
// where a path's check isn't kept as often as the paths hold a placeholder, where no file holds what
// one of its cuts is for, or where the members the models check as ones that may be null aren't the
// ones the document names, as often as it names them.

const CUTS = ['required', 'pattern', 'length', 'range', 'null', 'enum', 'listed enum', 'enum of a list'];

if ($argc < 6) {
    fail('Run it as: php scripts/checks.php <placeholders> <nullable> <api> <interface> <model>...');
}
[, $placeholders, $nullable, $api, $interface] = $argv;
$cut = array_fill_keys(CUTS, 0);
$kept = 0;
$missing = [];
$files = [
    $api => calls(read($api), $api, $cut, $kept),
    $interface => described(read($interface), $interface, 'array', 'bool'),
];
foreach (array_slice($argv, 5) as $model) {
    $files[$model] = described(
        model(read($model), $model, $cut, $missing),
        $model,
        'array invalid properties with reasons',
        'bool True if all properties are valid',
    );
}
if ((string) $kept !== $placeholders) {
    fail("$api keeps $kept checks of a path's id, where the paths hold $placeholders placeholders: see how the generator checks them.");
}
foreach ($cut as $name => $count) {
    if ($count === 0) {
        fail("No file holds what the $name cut is for: see how openapi-generator writes it now.");
    }
}
$named = [];
foreach ($nullable === '' ? [] : explode(',', $nullable) as $one) {
    [$name, $count] = explode(':', $one);
    $named[$name] = (int) $count;
}
$found = array_count_values($missing);
ksort($named);
ksort($found);
if ($found !== $named) {
    $shown = static fn (array $members): string => implode(', ', array_map(
        static fn (string $name, int $count): string => "$name ($count)",
        array_keys($members),
        $members,
    )) ?: 'none';
    fail('The models check as members that may be null ' . $shown($found) . ', where the document names '
        . $shown($named) . ': see how openapi-generator reads a schema that holds null.');
}
foreach ($files as $file => $text) {
    if (file_put_contents($file, $text) === false) {
        fail("$file can't be written.");
    }
}

function fail(string $why): never
{
    fwrite(STDERR, $why . "\n");
    exit(1);
}

function read(string $file): string
{
    $text = file_get_contents($file);
    if ($text === false) {
        fail("$file can't be read.");
    }

    return $text;
}

// The checks each call makes before it builds its request, which sit between the opening of the
// function that builds it and its path: each goes, but the one of a path's id.
function calls(string $text, string $api, array &$cut, int &$kept): string
{
    // The operations, each by its method with the HTTP answer: a request is built by the operation's
    // name and "Request", which an operation's own name may end in too, as getSigningRequest does.
    if (preg_match_all('~^    public function (\w+)WithHttpInfo\(~m', $text, $operations) === 0) {
        fail("$api holds no operation as this script knows one: see how to find them.");
    }
    $builder = 'public function (' . implode('|', $operations[1]) . ')Request\(';
    $text = preg_replace_callback(
        '~^(    ' . $builder . '[^\n]*\)\n    \{\n)(.*?)^(        \$resourcePath = \'([^\'\n]*)\';\n)~ms',
        static function (array $m) use ($api, &$cut, &$kept): string {
            [, $head, $operation, $checks, $tail, $path] = $m;
            $required = '~\A        // verify the required parameter \'(\w+)\' is set\n'
                . '        if \(\$\1 === null \|\| \(is_array\(\$\1\) && count\(\$\1\) === 0\)\) \{\n'
                . '            throw new \\\\InvalidArgumentException\(\n'
                . '                \'Missing the required parameter \$\1 when calling (\w+)\'\n'
                . '            \);\n'
                . '        \}\n~';
            $single = '~\A        if \([^\n]*\) \{\n            throw new \\\\InvalidArgumentException\(([^\n]*)\);\n        \}\n~';
            $kinds = [
                'pattern' => '~\A"invalid value for \\\\"(\w+)\\\\" when calling \w+\.(\w+), must conform to the pattern [^\n]*\."\z~',
                'length' => '~\A\'invalid length for "\$(\w+)" when calling \w+\.(\w+), must be (?:smaller|bigger) than or equal to [0-9]+\.\'\z~',
                'range' => '~\A\'invalid value for "\$(\w+)" when calling \w+\.(\w+), must be (?:smaller|bigger) than or equal to [0-9.]+\.\'\z~',
            ];
            $out = '';
            while ($checks !== '') {
                if (preg_match('~\A[ ]*\n~', $checks, $b) === 1) {
                    $checks = substr($checks, strlen($b[0]));
                } elseif (preg_match($required, $checks, $r) === 1 && $r[2] === $operation) {
                    if (str_contains($path, '{' . $r[1] . '}')) {
                        if ($r[1] !== 'id') {
                            fail("$api's $operation takes a path parameter, \$$r[1], whose words this script doesn't know.");
                        }
                        $out .= "        // An id whose segment is empty, \".\" or \"..\" would ask another route: curl squashes a dot segment.\n"
                            . "        if (in_array(ObjectSerializer::toPathValue(\$id), ['', '.', '..'], true)) {\n"
                            . "            throw new \\InvalidArgumentException('$operation needs an id.');\n"
                            . "        }\n";
                        $kept++;
                    } else {
                        $cut['required']++;
                    }
                    $checks = substr($checks, strlen($r[0]));
                } elseif (preg_match($single, $checks, $s) === 1) {
                    $kind = null;
                    foreach ($kinds as $name => $words) {
                        if (preg_match($words, $s[1], $w) === 1 && $w[2] === $operation) {
                            $kind = $name;
                        }
                    }
                    if ($kind === null) {
                        fail("$api's $operation checks what it is given in words this script doesn't know: $s[1]");
                    }
                    $cut[$kind]++;
                    $checks = substr($checks, strlen($s[0]));
                } else {
                    fail("$api's $operation checks what it is given in a way this script doesn't know: " . strtok($checks, "\n"));
                }
            }

            return $head . $out . ($out === '' ? '' : "\n") . $tail;
        },
        $text,
        -1,
        $built,
    );
    if ($built !== count($operations[1]) || $built !== preg_match_all('~^    ' . $builder . '~m', $text)) {
        fail("$api doesn't build each request as this script knows: see how to cut its checks.");
    }
    if (preg_match_all('~InvalidArgumentException\(~', $text) !== $kept) {
        fail("$api still throws where this script kept no check: see what it checks.");
    }

    return $text;
}

// A model's setters take what they're given, and its list of what is wrong with it names its
// required members alone: one that may be null where it isn't set, even to null, and any other where
// it is null.
function model(string $text, string $model, array &$cut, array &$missing): string
{
    $null = '~^        if \(is_null\(\$(\w+)\)\) \{\n'
        . '            throw new \\\\InvalidArgumentException\(\'non-nullable \1 cannot be null\'\);\n'
        . '        \}\n~m';
    $enum = '~^        \$allowedValues = \$this->get\w+AllowableValues\(\);\n'
        . '        if \(!in_array\(\$(\w+), \$allowedValues, true\)\) \{\n'
        . '            throw new \\\\InvalidArgumentException\(\n'
        . '                sprintf\(\n'
        . '                    "Invalid value \'%s\' for \'\1\', must be one of \'%s\'",\n'
        . '                    \$\1,\n'
        . '                    implode\("\', \'", \$allowedValues\)\n'
        . '                \)\n'
        . '            \);\n'
        . '        \}\n~m';
    $listed = '~^        \$allowedValues = \$this->get\w+AllowableValues\(\);\n'
        . '        if \(!is_null\(\$this->container\[\'(\w+)\'\]\) && !in_array\(\$this->container\[\'\1\'\], \$allowedValues, true\)\) \{\n'
        . '            \$invalidProperties\[\] = sprintf\(\n'
        . '                "invalid value \'%s\' for \'\1\', must be one of \'%s\'",\n'
        . '                \$this->container\[\'\1\'\],\n'
        . '                implode\("\', \'", \$allowedValues\)\n'
        . '            \);\n'
        . '        \}\n~m';
    // A list's setter checks each of its values at once, as the events a webhook is made for.
    $each = '~^        \$allowedValues = \$this->get\w+AllowableValues\(\);\n'
        . '        if \(array_diff\(\$(\w+), \$allowedValues\)\) \{\n'
        . '            throw new \\\\InvalidArgumentException\(\n'
        . '                sprintf\(\n'
        . '                    "Invalid value for \'\1\', must be one of \'%s\'",\n'
        . '                    implode\("\', \'", \$allowedValues\)\n'
        . '                \)\n'
        . '            \);\n'
        . '        \}\n~m';
    foreach (['null' => $null, 'enum' => $enum, 'listed enum' => $listed, 'enum of a list' => $each] as $name => $pattern) {
        $text = preg_replace($pattern, '', $text, -1, $count);
        $cut[$name] += $count;
    }
    // A name that is none of the model's members stays refused, in the SDK's words, by the member()
    // templates/model_generic.mustache writes, and each way a caller reaches a member by its name
    // stays as that template writes it: its constructor's array, each offset and each property, a
    // member by reference. A value given or written into by such a name would be left out of the
    // request, and a read or an unset by it would reach no member, with no word.
    $member = '~^            throw new \\\\InvalidArgumentException\(sprintf\(\n'
        . '                \\\\[\w\\\\]+\\\\Messages::MEMBER_UNKNOWN,\n~m';
    if (preg_match_all($member, $text) !== 1) {
        fail("$model doesn't refuse a name that is none of its members as templates/model_generic.mustache does: see how the generator wrote it.");
    }
    // A model that holds a credential keeps it wrapped (Credential.php): its offset answers a copy
    // of that member, null or set, so no write through it reaches the model, and what an offset or a
    // property is given stays out of a trace.
    preg_match_all('~^        return \$this->container\[\'(\w+)\'\]\?->value\(\);\n~m', $text, $held);
    $copy = '';
    foreach ($held[1] as $name) {
        $copy .= "        // A credential is held wrapped: what this answers is a copy, which a write doesn't reach.\n"
            . "        if (\$offset === '$name') {\n"
            . "            \$shown = \$this->container['$name']?->value();\n\n"
            . "            return \$shown;\n        }\n";
    }
    $kept = $held[1] === [] ? '' : '#[\\SensitiveParameter] ';
    $ways = [
        "        foreach (array_keys(\$data ?? []) as \$name) {\n            self::member(\$name);\n        }\n",
        "    private static function isMember(mixed \$name): bool\n    {\n"
            . "        return is_string(\$name) && array_key_exists(\$name, static::openAPITypes());\n    }\n",
        "        if (!self::isMember(\$name)) {\n            throw new \\InvalidArgumentException(sprintf(\n",
        "    public function offsetExists(mixed \$offset): bool\n    {\n"
            . "        return self::isMember(\$offset) && isset(\$this->container[\$offset]);\n    }\n",
        "    #[\\ReturnTypeWillChange]\n    public function &offsetGet(mixed \$offset)\n    {\n"
            . "        self::member(\$offset);\n$copy\n        return \$this->container[\$offset];\n    }\n",
        "    public function offsetSet(\$offset, $kept\$value): void\n    {\n"
            . "        self::member(\$offset);\n        \$this->{static::setters()[\$offset]}(\$value);\n    }\n",
        "    public function offsetUnset(mixed \$offset): void\n    {\n        self::member(\$offset);\n",
        "        unset(\$this->container[\$offset]);\n        \$this->container[\$offset] = null;\n"
            . "        \$this->openAPINullablesSetToNull = array_diff(\$this->openAPINullablesSetToNull, [\$offset]);\n    }\n",
        "    public function &__get(string \$name): mixed\n    {\n        return \$this->offsetGet(\$name);\n    }\n",
        "    public function __set(string \$name, {$kept}mixed \$value): void\n    {\n        \$this->offsetSet(\$name, \$value);\n    }\n",
        "    public function __isset(string \$name): bool\n    {\n        return \$this->offsetExists(\$name);\n    }\n",
        "    public function __unset(string \$name): void\n    {\n        \$this->offsetUnset(\$name);\n    }\n",
    ];
    foreach ($ways as $way) {
        if (substr_count($text, $way) !== 1) {
            fail("$model doesn't reach its members by their names as templates/model_generic.mustache does: see how the generator wrote it.");
        }
    }
    if (substr_count($text, 'InvalidArgumentException') !== 1 || str_contains($text, 'AllowableValues();')) {
        fail("$model still checks a value in a way this script doesn't know: see how to cut it.");
    }
    $nullables = '~^    protected static array \$openAPINullables = \[\n((?:        \'\w+\' => (?:true|false),?\n)*)    \];\n~m';
    if (preg_match_all('~^    protected static array \$openAPINullables = ~m', $text) !== 1 || preg_match($nullables, $text, $n) !== 1) {
        fail("$model says which of its members may be null in a way this script doesn't know: see how to read it.");
    }
    preg_match_all('~^        \'(\w+)\' => true~m', $n[1], $nullable);
    $names = '~^    protected static \$attributeMap = \[\n((?:        \'\w+\' => \'\w+\',?\n)*)    \];\n~m';
    if (preg_match_all('~^    protected static \$attributeMap = ~m', $text) !== 1 || preg_match($names, $text, $a) !== 1) {
        fail("$model names its members in the document in a way this script doesn't know: see how to read it.");
    }
    preg_match_all('~^        \'(\w+)\' => \'(\w+)\'~m', $a[1], $pairs);
    $named = array_combine($pairs[1], $pairs[2]);
    $entry = '        if \(\$this->container\[\'(\w+)\'\] === null\) \{\n'
        . '            \$invalidProperties\[\] = "\'\g{-1}\' can\'t be null";\n'
        . '        \}\n';
    $text = (string) preg_replace_callback(
        '~^' . $entry . '~m',
        static function (array $e) use ($nullable, $named, $model, &$missing): string {
            if (!in_array($e[1], $nullable[1], true)) {
                return $e[0];
            }
            if (!isset($named[$e[1]])) {
                fail("$model checks a member, $e[1], that it doesn't name in the document.");
            }
            $missing[] = $named[$e[1]];

            return "        if (\$this->container['$e[1]'] === null && !\$this->isNullableSetToNull('$e[1]')) {\n"
                . "            \$invalidProperties[] = \"'$e[1]' is missing\";\n"
                . "        }\n";
        },
        $text,
    );
    $unset = '        if \(\$this->container\[\'(\w+)\'\] === null && !\$this->isNullableSetToNull\(\'\g{-1}\'\)\) \{\n'
        . '            \$invalidProperties\[\] = "\'\g{-1}\' is missing";\n'
        . '        \}\n';
    $list = '~^    public function listInvalidProperties\(\)\n    \{\n        \$invalidProperties = \[\];\n(?:\n|' . $entry . '|' . $unset . ')*'
        . '        return \$invalidProperties;\n    \}\n~m';
    if (preg_match_all('~^    public function listInvalidProperties\(~m', $text) !== 1 || preg_match($list, $text) !== 1) {
        fail("$model's list of what is wrong with it holds what this script doesn't know: see how to cut it.");
    }

    return $text;
}

// What listInvalidProperties and valid say they do, in the model interface and in each model, is
// what they do once the checks are cut: they check the required members alone. $list and $valid are
// the words the generator puts after each one's @return there.
function described(string $text, string $file, string $list, string $valid): string
{
    $words = [
        "    /**\n     * Show all the invalid properties with reasons.\n     *\n     * @return $list\n     */\n    public function listInvalidProperties()"
            => "    /**\n     * Names each required member the model doesn't hold.\n     *\n     * @return string[]\n     */\n    public function listInvalidProperties()",
        "    /**\n     * Validate all the properties in the model\n     * return true if all passed\n     *\n     * @return $valid\n     */\n    public function valid()"
            => "    /**\n     * Whether the model holds each of its required members.\n     *\n     * @return bool\n     */\n    public function valid()",
    ];
    foreach ($words as $said => $true) {
        if (substr_count($text, $said) !== 1) {
            fail("$file says what its check of its members does in words this script doesn't know: see how to put them right.");
        }
        $text = str_replace($said, $true, $text);
    }

    return $text;
}
