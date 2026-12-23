<?php
/**
 * XipSign API
 *
 * The version of the OpenAPI document: 2026-09-26
 */

namespace XipHub\XipSign\Sdk\Model;

use \ArrayAccess;
use \XipHub\XipSign\Sdk\ObjectSerializer;

/**
 * @implements \ArrayAccess<string, mixed>
 */
class SigningRequestFilledInnerValue implements ModelInterface, ArrayAccess, \JsonSerializable
{
    use \XipHub\XipSign\Sdk\ByKind;

    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'SigningRequest_filled_inner_value';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'kind' => 'string',
        'text' => 'string',
        'day' => '\DateTime',
        'checked' => 'bool',
        'name' => 'string',
        'markSha256' => 'string',
        'signer' => '\XipHub\XipSign\Sdk\Model\SigningRequestFilledInnerValueSigner'
    ];

    /**
      * Array of property to format mappings. Used for (de)serialization
      *
      * @var string[]
      * @phpstan-var array<string, string|null>
      * @psalm-var array<string, string|null>
      */
    protected static $openAPIFormats = [
        'kind' => null,
        'text' => null,
        'day' => 'date',
        'checked' => null,
        'name' => null,
        'markSha256' => null,
        'signer' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'kind' => false,
        'text' => false,
        'day' => false,
        'checked' => false,
        'name' => false,
        'markSha256' => false,
        'signer' => false
    ];

    /**
      * If a nullable field gets set to null, insert it here
      *
      * @var boolean[]
      */
    protected array $openAPINullablesSetToNull = [];

    /**
     * Array of property to type mappings.
     *
     * @return array
     */
    public static function openAPITypes()
    {
        return self::$openAPITypes;
    }

    /**
     * Array of property to format mappings.
     *
     * @return array
     */
    public static function openAPIFormats()
    {
        return self::$openAPIFormats;
    }

    /**
     * Array of nullable properties
     *
     * @return array
     */
    protected static function openAPINullables(): array
    {
        return self::$openAPINullables;
    }

    /**
     * Array of nullable field names deliberately set to null
     *
     * @return boolean[]
     */
    private function getOpenAPINullablesSetToNull(): array
    {
        return $this->openAPINullablesSetToNull;
    }

    /**
     * Setter - Array of nullable field names deliberately set to null
     *
     * @param boolean[] $openAPINullablesSetToNull
     */
    private function setOpenAPINullablesSetToNull(array $openAPINullablesSetToNull): void
    {
        $this->openAPINullablesSetToNull = $openAPINullablesSetToNull;
    }

    /**
     * Checks if a property is nullable
     */
    public static function isNullable(string $property): bool
    {
        return self::openAPINullables()[$property] ?? false;
    }

    /**
     * Checks if a nullable property is set to null.
     */
    public function isNullableSetToNull(string $property): bool
    {
        return in_array($property, $this->getOpenAPINullablesSetToNull(), true);
    }

    /**
     * Array of attributes where the key is the local name,
     * and the value is the original name
     *
     * @var string[]
     */
    protected static $attributeMap = [
        'kind' => 'kind',
        'text' => 'text',
        'day' => 'day',
        'checked' => 'checked',
        'name' => 'name',
        'markSha256' => 'mark_sha256',
        'signer' => 'signer'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'kind' => 'setKind',
        'text' => 'setText',
        'day' => 'setDay',
        'checked' => 'setChecked',
        'name' => 'setName',
        'markSha256' => 'setMarkSha256',
        'signer' => 'setSigner'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'kind' => 'getKind',
        'text' => 'getText',
        'day' => 'getDay',
        'checked' => 'getChecked',
        'name' => 'getName',
        'markSha256' => 'getMarkSha256',
        'signer' => 'getSigner'
    ];

    /**
     * Array of attributes where the key is the local name,
     * and the value is the original name
     *
     * @return array
     */
    public static function attributeMap()
    {
        return self::$attributeMap;
    }

    /**
     * Array of attributes to setter functions
     *
     * @return array
     */
    public static function setters()
    {
        return self::$setters;
    }

    /**
     * Array of attributes to getter functions
     *
     * @return array
     */
    public static function getters()
    {
        return self::$getters;
    }

    /**
     * The original name of the model.
     *
     * @return string
     */
    public function getModelName()
    {
        return self::$openAPIModelName;
    }


    /**
     * Associative array for storing property values
     *
     * @var mixed[]
     */
    protected $container = [];

    /**
     * @param mixed[]|null $data Associated array of property values
     *                      initializing the model
     */
    public function __construct(?array $data = null)
    {
        foreach (array_keys($data ?? []) as $name) {
            self::member($name);
        }
        $this->setIfExists('kind', $data ?? [], null);
        $this->setIfExists('text', $data ?? [], null);
        $this->setIfExists('day', $data ?? [], null);
        $this->setIfExists('checked', $data ?? [], null);
        $this->setIfExists('name', $data ?? [], null);
        $this->setIfExists('markSha256', $data ?? [], null);
        $this->setIfExists('signer', $data ?? [], null);
    }

    /**
    * Sets $this->container[$variableName] to the given data or to the given default Value; if $variableName
    * is nullable and its value is set to null in the $fields array, then mark it as "set to null" in the
    * $this->openAPINullablesSetToNull array
    *
    * @param string $variableName
    * @param array  $fields
    * @param mixed  $defaultValue
    */
    private function setIfExists(string $variableName, array $fields, $defaultValue): void
    {
        if (self::isNullable($variableName) && array_key_exists($variableName, $fields) && is_null($fields[$variableName])) {
            $this->openAPINullablesSetToNull[] = $variableName;
        }

        $this->container[$variableName] = $fields[$variableName] ?? $defaultValue;
    }

    /**
     * The members each kind of the value has besides its kind, by the API's names: a known kind is held
     * to its own.
     */
    public static function kinds(): array
    {
        return ['text' => ['text'], 'day' => ['day'], 'checkbox' => ['checked'], 'file' => ['name'], 'mark' => ['mark_sha256', 'signer']];
    }

    /**
     * Whether a name is one of the model's members.
     */
    private static function isMember(mixed $name): bool
    {
        return is_string($name) && array_key_exists($name, static::openAPITypes());
    }

    /**
     * Throws where a name isn't one of the model's members: a value given or written into by it would
     * be left out of the request, and a read or an unset by it would reach no member, with no word.
     */
    private static function member(mixed $name): void
    {
        if (!self::isMember($name)) {
            throw new \InvalidArgumentException(sprintf(
                \XipHub\XipSign\Sdk\Messages::MEMBER_UNKNOWN,
                is_string($name) || is_int($name) ? $name : get_debug_type($name),
                'SigningRequestFilledInnerValue'
            ));
        }
    }

    /**
     * Names each required member the model doesn't hold.
     *
     * @return string[]
     */
    public function listInvalidProperties()
    {
        $invalidProperties = [];

        if ($this->container['kind'] === null) {
            $invalidProperties[] = "'kind' can't be null";
        }
        return $invalidProperties;
    }

    /**
     * Whether the model holds each of its required members.
     *
     * @return bool
     */
    public function valid()
    {
        return count($this->listInvalidProperties()) === 0;
    }


    /**
     * Gets kind
     *
     * @return string
     */
    public function getKind()
    {
        return $this->container['kind'];
    }

    /**
     * Sets kind
     *
     * @param string $kind
     *
     * @return self
     */
    public function setKind($kind)
    {
        $this->container['kind'] = $kind;

        return $this;
    }

    /**
     * Gets text
     *
     * @return string|null
     */
    public function getText()
    {
        return $this->container['text'];
    }

    /**
     * Sets text
     *
     * @param string|null $text
     *
     * @return self
     */
    public function setText($text)
    {
        $this->container['text'] = $text;

        return $this;
    }

    /**
     * Gets day
     *
     * @return \DateTime|null
     */
    public function getDay()
    {
        return $this->container['day'];
    }

    /**
     * Sets day
     *
     * @param \DateTime|null $day
     *
     * @return self
     */
    public function setDay($day)
    {
        $this->container['day'] = $day;

        return $this;
    }

    /**
     * Gets checked
     *
     * @return bool|null
     */
    public function getChecked()
    {
        return $this->container['checked'];
    }

    /**
     * Sets checked
     *
     * @param bool|null $checked
     *
     * @return self
     */
    public function setChecked($checked)
    {
        $this->container['checked'] = $checked;

        return $this;
    }

    /**
     * Gets name
     *
     * @return string|null
     */
    public function getName()
    {
        return $this->container['name'];
    }

    /**
     * Sets name
     *
     * @param string|null $name
     *
     * @return self
     */
    public function setName($name)
    {
        $this->container['name'] = $name;

        return $this;
    }

    /**
     * Gets markSha256
     *
     * @return string|null
     */
    public function getMarkSha256()
    {
        return $this->container['markSha256'];
    }

    /**
     * Sets markSha256
     *
     * @param string|null $markSha256
     *
     * @return self
     */
    public function setMarkSha256($markSha256)
    {
        $this->container['markSha256'] = $markSha256;

        return $this;
    }

    /**
     * Gets signer
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestFilledInnerValueSigner|null
     */
    public function getSigner()
    {
        return $this->container['signer'];
    }

    /**
     * Sets signer
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestFilledInnerValueSigner|null $signer
     *
     * @return self
     */
    public function setSigner($signer)
    {
        $this->container['signer'] = $signer;

        return $this;
    }
    /**
     * Returns true if offset exists. False otherwise.
     *
     * @param integer|string $offset
     */
    public function offsetExists(mixed $offset): bool
    {
        return self::isMember($offset) && isset($this->container[$offset]);
    }

    /**
     * Gets offset.
     *
     * @param string $offset
     *
     * @return mixed|null
     */
    #[\ReturnTypeWillChange]
    public function &offsetGet(mixed $offset)
    {
        self::member($offset);

        return $this->container[$offset];
    }

    /**
     * Sets value based on offset.
     *
     * @param string $offset
     * @param mixed  $value  Value to be set
     */
    public function offsetSet($offset, $value): void
    {
        self::member($offset);
        $this->{static::setters()[$offset]}($value);
    }

    /**
     * Unsets offset.
     *
     * @param string $offset
     */
    public function offsetUnset(mixed $offset): void
    {
        self::member($offset);
        // Unset as an array's element is, so that a reference taken to the member keeps its value;
        // then null, which the getter reads with no warning and, off the members set to null, the
        // request leaves out.
        unset($this->container[$offset]);
        $this->container[$offset] = null;
        $this->openAPINullablesSetToNull = array_diff($this->openAPINullablesSetToNull, [$offset]);
    }

    /**
     * Gets a member by its name, as its offset does: by reference, so that a write into it lands in
     * the model.
     */
    public function &__get(string $name): mixed
    {
        return $this->offsetGet($name);
    }

    /**
     * Sets a member by its name, as its offset does.
     */
    public function __set(string $name, mixed $value): void
    {
        $this->offsetSet($name, $value);
    }

    /**
     * Answers isset() and empty() for a member by its name, as its offset does.
     */
    public function __isset(string $name): bool
    {
        return $this->offsetExists($name);
    }

    /**
     * Unsets a member by its name, as its offset does.
     */
    public function __unset(string $name): void
    {
        $this->offsetUnset($name);
    }

    /**
     * Serializes the object to a value that can be serialized natively by json_encode().
     *
     * @return mixed Returns data which can be serialized by json_encode(), which is a value
     * of any type other than a resource.
     */
    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
       return ObjectSerializer::sanitizeForSerialization($this);
    }

    /**
     * Gets the string presentation of the object
     *
     * @return string
     */
    public function __toString()
    {
        return json_encode(
            ObjectSerializer::sanitizeForSerialization($this),
            JSON_PRETTY_PRINT
        );
    }

    /**
     * Gets a header-safe presentation of the object
     *
     * @return string
     */
    public function toHeaderValue()
    {
        return json_encode(ObjectSerializer::sanitizeForSerialization($this));
    }
}


