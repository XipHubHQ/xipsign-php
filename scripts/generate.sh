#!/bin/sh
# Makes the SDK from openapi.json, the API's document: scripts/sdk-document.jq writes the document
# it is generated from, openapi-generator 7.17.0 generates the client from that with
# openapi-generator.yaml and, from templates/, its model template changed so that a model reaches
# each of its members by its name, a member by reference, and refuses any other name, and this
# script cuts from what it wrote the debug switch, the credential settings, the asynchronous calls
# and the reading of answers, puts the SDK's own reading and printing in their place, gives its
# error the API's refusal, has its reader tell a member that came as null from one that didn't
# come and its serializer leave the arrays it is given as they are, cuts the checks the API makes
# itself (scripts/checks.php) and the comments that say nothing of the SDK (scripts/comments.php),
# puts right what its comments say wrongly, and writes ApiVersion.php from the document's
# info.version and server. Nothing it writes is edited by hand.
# The SDK's own files, XipSign.php and those it uses, are not the generator's, and it leaves them
# as they are. It takes jq and php from the PATH, and the generator is openapi-generator-cli on the
# PATH or, where OPENAPI_GENERATOR_JAR names one, that jar run by java. Nothing is fetched.
set -eu
cd "$(dirname "$0")/.."

generator() {
  if [ -n "${OPENAPI_GENERATOR_JAR:-}" ]; then
    java -jar "$OPENAPI_GENERATOR_JAR" "$@"
  else
    openapi-generator-cli "$@"
  fi
}
have=$(generator version)
if [ "$have" != 7.17.0 ]; then
  echo "openapi-generator is $have, and this SDK is generated with 7.17.0." >&2
  exit 1
fi

if ! version=$(jq -er '.info.version | select(test("^[0-9]{4}-[0-9]{2}-[0-9]{2}$"))' openapi.json); then
  echo "openapi.json's info.version is not a day, as 2026-09-26 is." >&2
  exit 1
fi
if ! title=$(jq -er '.info.title | select(test("^[A-Za-z0-9 ]+$"))' openapi.json); then
  echo "openapi.json's info.title is not words of letters and digits, as XipSign API is." >&2
  exit 1
fi
if ! origin=$(jq -er '.servers
  | select(length == 1 and (.[0] | keys) == ["url"])
  | .[0].url | select(test("^https://[a-z0-9.-]+$"))' openapi.json); then
  echo "openapi.json's servers aren't one https address." >&2
  exit 1
fi

work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
jq -f scripts/sdk-document.jq openapi.json > "$work/openapi.json"

# The PHP files the last run wrote go first, so that one the document no longer makes doesn't stay,
# and ApiVersion.php, this script's.
if [ -f .openapi-generator/FILES ]; then
  grep -E '^src/([A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php$' .openapi-generator/FILES | while IFS= read -r file; do
    rm -f "./$file"
  done
fi
rm -f src/ApiVersion.php

generator generate -g php -i "$work/openapi.json" -o . -c openapi-generator.yaml -t templates

api=src/Api/XipSignApi.php
configuration=src/Configuration.php

# Cuts from a file each member of its class whose first line matches a pattern, with the docblock
# over it: a function up to its closing brace, a property its one line. The file must hold as many
# as are named, so that a generator that writes one another way stops here.
cut_members() {
  if ! awk -v want="$2" -v member="$3" '
      skipping { if ($0 == "    }") { skipping = 0; after = 1 } next }
      $0 == "    /**" { docblock = 1 }
      docblock { held = held $0 "\n"; if ($0 == "     */") docblock = 0; next }
      $0 ~ member {
        held = ""; cut++
        if ($0 ~ /^    (public|private) function /) skipping = 1; else after = 1
        next
      }
      after && /^$/ { after = 0; next }
      { after = 0; printf "%s", held; held = ""; print }
      END { printf "%s", held; exit !(cut == want && !skipping && !docblock) }
    ' "$1" > "$work/cut.php"; then
    echo "openapi-generator wrote $1 another way: see how to cut from it what $3 names." >&2
    exit 1
  fi
  cat "$work/cut.php" > "$1"
}

# Puts one of the SDK's traits at the head of a file's class.
use_trait() {
  if ! LINE="    use \\XipHub\\XipSign\\Sdk\\$2;" awk '
      { print }
      /^class [A-Za-z0-9]+( (extends|implements) .*)?$/ { class = 1; next }
      class && /^[{]$/ { print ENVIRON["LINE"]; print ""; class = 0; added++ }
      END { exit !(added == 1) }
    ' "$1" > "$work/cut.php"; then
    echo "openapi-generator wrote the class of $1 another way: see where $2 goes." >&2
    exit 1
  fi
  cat "$work/cut.php" > "$1"
}

# The generator's debug switch writes each request whole to a file or the output, the key among its
# headers. It comes out of the call that turns it on and of the settings.
if ! awk '
    !inside && $0 == "        if ($this->config->getDebug()) {" { inside = 1; blocks++; next }
    inside { if ($0 == "        }") inside = 0; next }
    { print }
    END { exit !(blocks == 1 && !inside) }
  ' "$api" > "$work/cut.php"; then
  echo "openapi-generator wrote its debug switch another way in $api: see how to leave it out." >&2
  exit 1
fi
cat "$work/cut.php" > "$api"

# The settings' debug switch, and the generator's own ways to hand the client a key, which nothing
# of XipSign reads: it takes your API key as it is made.
cut_members "$configuration" 22 '^    (protected [$](apiKeys|apiKeyPrefixes|accessToken|username|password|debug|debugFile)[ ;]|public function (setApiKey|getApiKey|setApiKeyPrefix|getApiKeyPrefix|setAccessToken|getAccessToken|setUsername|getUsername|setPassword|getPassword|setDebug|getDebug|setDebugFile|getDebugFile|getApiKeyWithPrefix)[(])'

# The asynchronous calls, two a call of the API, read answers and report failures their own way,
# with an answer's text in what they raise. The SDK offers the calls that wait.
operations=$(jq '[.paths[][] | objects | select(has("operationId"))] | length' "$work/openapi.json")
cut_members "$api" "$((operations * 2))" '^    public function [A-Za-z0-9]+Async(WithHttpInfo)?[(]'

# A call with nothing to answer, as deleteWebhook is, goes through with a 204 alone: the generator
# takes any success for it, so a gateway's page at 200 would read as one. It fails as an answer that
# can't be read.
empty=$(jq '[.paths[][] | objects | select(has("operationId"))
  | select([.responses | to_entries[] | select(.key | startswith("2")) | .value | has("content")] | any | not)] | length' "$work/openapi.json")
if ! awk -v want="$empty" '
    $0 == "            return [null, $statusCode, $response->getHeaders()];" {
      print "            if ($statusCode !== 204) {"
      print "                throw new ApiException(\\XipHub\\XipSign\\Sdk\\Messages::ANSWER_UNREADABLE, $statusCode);"
      print "            }"
      print ""
      made++
    }
    { print }
    END { exit !(made + 0 == want) }
  ' "$api" > "$work/cut.php"; then
  echo "openapi-generator wrote a call with nothing to answer another way in $api: see how to take a 204 alone." >&2
  exit 1
fi
cat "$work/cut.php" > "$api"

# The reading of a successful answer is the SDK's own, ReadsAnswers.php.
cut_members "$api" 1 '^    private function handleResponseWithDataType[(]'
use_trait "$api" ReadsAnswers

# The generated class quotes an answer in the errors it raises itself, which what XipSign.php
# sends through never lets it reach: the class is made to be extended alone.
if ! awk '$0 == "class XipSignApi" { $0 = "abstract class XipSignApi"; made++ } { print } END { exit !(made == 1) }' "$api" > "$work/cut.php"; then
  echo "openapi-generator wrote the class of $api another way: see how to make it abstract." >&2
  exit 1
fi
cat "$work/cut.php" > "$api"

# What a call throws also gives the API's refusal, by Refuses.php.
use_trait src/ApiException.php Refuses

# The address of a sealed copy, a signing session, a draft's preparing page or a signing request's
# document is its own credential, and so is a new webhook's signing secret: each class that prints
# one, its own member or one of a model it holds, prints it hidden, by Unprinted.php.
for model in SealedCopyDownload SigningSession DraftCreated \
  SigningRequest SigningRequestDocumentsInner SigningRequestDocumentsInnerLink WebhookCreated; do
  cut_members "src/Model/$model.php" 1 '^    public function __toString[(]'
  use_trait "src/Model/$model.php" Unprinted
done

# Each class that holds a credential of its own keeps it wrapped in a Credential, by templates/, as
# scripts/sdk-document.jq marks it.
for member in SealedCopyDownload:url SigningSession:embedUrl DraftCreated:prepareUrl \
  SigningRequestDocumentsInnerLink:url WebhookCreated:secret; do
  model=${member%%:*}
  if ! grep -q -F "return \$this->container['${member#*:}']?->value();" "src/Model/$model.php"; then
    echo "openapi-generator doesn't wrap $model's ${member#*:}: see how to keep it from being shown." >&2
    exit 1
  fi
done

# What a signing request shows as filled in is one of several kinds, which ByKind.php reads by its
# kind, and an event of a recipient's turn names the recipient, which EventRecipient.php answers.
use_trait src/Model/SigningRequestFilledInnerValue.php ByKind
use_trait src/Model/WebhookEvent.php EventRecipient

# A refusal is thrown, never returned, so no call's @return names it.
sed -E '/^     [*] @return /s#[|]\\XipHub\\XipSign\\Sdk\\Model\\ApiError##g' "$api" > "$work/cut.php"
cat "$work/cut.php" > "$api"

# A required member that may be null must come, as null or a value. The generator's reader sets
# such a member to null where it didn't come too, so that no model could tell it missing: it sets
# one to null only where it came as null, and leaves one that didn't come unset.
if ! awk '
    $0 == "                    if ($instance::isNullable($property)) {" {
      $0 = "                    if ($instance::isNullable($property) && is_object($data) && property_exists($data, $instance::attributeMap()[$property])) {"
      made++
    }
    { print }
    END { exit !(made == 1) }
  ' src/ObjectSerializer.php > "$work/cut.php"; then
  echo "openapi-generator reads a member that may be null another way: see how to tell one that didn't come." >&2
  exit 1
fi
cat "$work/cut.php" > src/ObjectSerializer.php

# A model that reads more of an answer than its members, as ByKind.php and EventRecipient.php do,
# is given the answer first, by asAnswered, and writes what it took, by asWritten.
if ! awk '
    $0 == "            $instance = new $class();" {
      print
      print "            if (method_exists($instance, \"asAnswered\") && $data instanceof \\stdClass) {"
      print "                $data = $instance->asAnswered($data);"
      print "            }"
      read++
      next
    }
    $0 == "            return (object)$values;" {
      print "            return method_exists($data, \"asWritten\") ? $data->asWritten((object)$values) : (object)$values;"
      written++
      next
    }
    { print }
    END { exit !(read == 1 && written == 1) }
  ' src/ObjectSerializer.php > "$work/cut.php"; then
  echo "openapi-generator reads or writes a model another way: see how to give it the answer." >&2
  exit 1
fi
cat "$work/cut.php" > src/ObjectSerializer.php

# The generator's serializer writes what it sends of each element of an array back into the array
# it was given. Where a model gives it one, an element a variable refers to, as the one a loop by
# reference leaves behind, is shared with the model's own array, so the write goes through to the
# model, which then holds what was sent in place of its element. The serializer writes them into an
# array of its own.
if ! awk '
    { line[NR] = $0 }
    END {
      old[1] = "        if (is_array($data)) {"
      old[2] = "            foreach ($data as $property => $value) {"
      old[3] = "                $data[$property] = self::sanitizeForSerialization($value);"
      old[4] = "            }"
      old[5] = "            return $data;"
      old[6] = "        }"
      for (i = 1; i <= NR; i++) {
        same = 1
        for (j = 1; j <= 6; j++) if (line[i + j - 1] != old[j]) same = 0
        if (!same) { print line[i]; continue }
        print old[1]
        print "            $values = [];"
        print old[2]
        print "                $values[$property] = self::sanitizeForSerialization($value);"
        print old[4]
        print "            return $values;"
        print old[6]
        i += 5
        made++
      }
      exit !(made == 1)
    }
  ' src/ObjectSerializer.php > "$work/cut.php"; then
  echo "openapi-generator serializes an array another way: see how to leave the array it is given as it is." >&2
  exit 1
fi
cat "$work/cut.php" > src/ObjectSerializer.php

# The checks the generator makes of what a call is given and of what a model holds go, but two,
# by scripts/checks.php, which counts a path's check against the placeholders of the paths, and
# holds the members the models let be null, where they must still come, to the required members
# whose schema in the document holds null: a type that holds null, or an anyOf or oneOf with a
# null. The models are held to them by name and by how many hold each, since a name may be null in
# one schema and not in another, as `checked` is in a signing request's field and in its condition.
placeholders=$(jq '[.paths | to_entries[] | .key as $path | .value[] | objects
  | select(has("operationId")) | $path | scan("[{][^}]*[}]")] | length' "$work/openapi.json")
if ! nullable=$(jq -er '. as $doc
  | def schema: if type == "object" and has("$ref")
      then (.["$ref"] | ltrimstr("#/") | split("/")) as $path | ($doc | getpath($path)) // error("a reference names nothing")
      else . end;
    def nullable: schema | (.type | if type == "array" then index("null") != null else . == "null" end)
      or ((.anyOf // .oneOf // []) | any(nullable));
  [.. | objects | select(has("properties") and (.required | type) == "array") | . as $o
    | .required[] | {name: ., nullable: (($o.properties[.] // {}) | nullable)}]
  | map(select(.nullable)) | group_by(.name) | map("\(.[0].name):\(length)") | join(",")' "$work/openapi.json"); then
  echo "The document's required members that may be null can't be read by name: see how to hold the models to them." >&2
  exit 1
fi
php scripts/checks.php "$placeholders" "$nullable" "$api" src/Model/ModelInterface.php $(grep -E '^src/Model/[A-Za-z0-9_]+\.php$' .openapi-generator/FILES | grep -v -x -F src/Model/ModelInterface.php)

if grep -n -E 'getDebug|setDebug|[$]debug|RequestOptions::DEBUG|[$](apiKeys|apiKeyPrefixes|accessToken|username|password)|(set|get)(ApiKey|AccessToken|Username|Password)|Async[(]|function handleResponseWithDataType|@return .*ApiError' "$api" "$configuration"; then
  echo "What the lines above hold was to be cut: see how to leave it out." >&2
  exit 1
fi

# The generator writes a comment's apostrophes, quotes and code marks as HTML's characters: they are
# written back.
cat > "$work/words.sed" <<'SED'
/^[[:space:]]*([*]|\/[*]|\/\/)/{
s/&#39;/'/g
s/&#x60;/`/g
s/&#x3D;/=/g
s/&quot;/"/g
s/&lt;/</g
s/&gt;/>/g
s/&amp;/\&/g
}
SED
grep -E '^src/([A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php$' .openapi-generator/FILES | while IFS= read -r file; do
  sed -E -f "$work/words.sed" "$file" > "$work/cut.php"
  cat "$work/cut.php" > "$file"
done
if grep -r -n -E '&(#[0-9]+|#x[0-9a-fA-F]+|amp|lt|gt|quot);' src; then
  echo "A line above still holds one of HTML's characters: see how to write it back." >&2
  exit 1
fi

# Three things the generator says that aren't so. Each file's header names a PHP version older than
# the one composer.json asks, so the line goes; and in the settings, the user agent has no such
# default, and the temporary folder is called the debug file.
grep -E '^src/([A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php$' .openapi-generator/FILES | while IFS= read -r file; do
  sed -E '/^ [*] PHP version [0-9]+[.][0-9]+$/d' "$file" > "$work/cut.php"
  cat "$work/cut.php" > "$file"
done
if grep -r -n 'PHP version [0-9]' src; then
  echo "A header still names a PHP version: see how to leave it out." >&2
  exit 1
fi
if ! awk '
    /^     [*] User agent of the HTTP request, set to / { print "     * User agent of the HTTP request"; agent++; next }
    $0 == "     * Debug file location (log to STDOUT by default)" { print "     * Temp folder path"; folder++; next }
    { print }
    END { exit !(agent == 1 && folder == 1) }
  ' "$configuration" > "$work/cut.php"; then
  echo "openapi-generator wrote the settings' comments another way: see how to put them right." >&2
  exit 1
fi
cat "$work/cut.php" > "$configuration"

# The document's server has no description, and the settings give it none.
if ! awk '
    /^ +"description" => "No description provided",$/ { sub(/"No description provided"/, "\"\""); made++ }
    { print }
    END { exit !(made == 1) }
  ' "$configuration" > "$work/cut.php"; then
  echo "openapi-generator wrote the server's description another way: see how to leave it out." >&2
  exit 1
fi
cat "$work/cut.php" > "$configuration"

# What the generator's comments say of the generator, and what they say that the code already
# shows, go, by scripts/comments.php.
php scripts/comments.php "$title" "$version" $(grep -E '^src/([A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php$' .openapi-generator/FILES)

cat > src/ApiVersion.php <<PHP
<?php

declare(strict_types=1);

// Written by scripts/generate.sh from openapi.json's info.version and server.

namespace XipHub\\XipSign\\Sdk;

final class ApiVersion
{
    /** The version of XipSign's API this SDK is generated from, which every request names. */
    public const VERSION = '$version';

    /** Where the API answers. */
    public const ORIGIN = '$origin';
}
PHP
