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
class SigningRequestPage implements ModelInterface, ArrayAccess, \JsonSerializable
{
    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'SigningRequestPage';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'data' => '\XipHub\XipSign\Sdk\Model\SigningRequestPageDataInner[]',
        'hasMore' => 'bool',
        'nextCursor' => 'string',
        'previousCursor' => 'string'
    ];

    /**
      * Array of property to format mappings. Used for (de)serialization
      *
      * @var string[]
      * @phpstan-var array<string, string|null>
      * @psalm-var array<string, string|null>
      */
    protected static $openAPIFormats = [
        'data' => null,
        'hasMore' => null,
        'nextCursor' => null,
        'previousCursor' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'data' => false,
        'hasMore' => false,
        'nextCursor' => true,
        'previousCursor' => true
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
        'data' => 'data',
        'hasMore' => 'has_more',
        'nextCursor' => 'next_cursor',
        'previousCursor' => 'previous_cursor'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'data' => 'setData',
        'hasMore' => 'setHasMore',
        'nextCursor' => 'setNextCursor',
        'previousCursor' => 'setPreviousCursor'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'data' => 'getData',
        'hasMore' => 'getHasMore',
        'nextCursor' => 'getNextCursor',
        'previousCursor' => 'getPreviousCursor'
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
        $this->setIfExists('data', $data ?? [], null);
        $this->setIfExists('hasMore', $data ?? [], null);
        $this->setIfExists('nextCursor', $data ?? [], null);
        $this->setIfExists('previousCursor', $data ?? [], null);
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
                'SigningRequestPage'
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

        if ($this->container['data'] === null) {
            $invalidProperties[] = "'data' can't be null";
        }
        if ($this->container['hasMore'] === null) {
            $invalidProperties[] = "'hasMore' can't be null";
        }
        if ($this->container['nextCursor'] === null && !$this->isNullableSetToNull('nextCursor')) {
            $invalidProperties[] = "'nextCursor' is missing";
        }
        if ($this->container['previousCursor'] === null && !$this->isNullableSetToNull('previousCursor')) {
            $invalidProperties[] = "'previousCursor' is missing";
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
     * Gets data
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestPageDataInner[]
     */
    public function getData()
    {
        return $this->container['data'];
    }

    /**
     * Sets data
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestPageDataInner[] $data
     *
     * @return self
     */
    public function setData($data)
    {
        $this->container['data'] = $data;

        return $this;
    }

    /**
     * Gets hasMore
     *
     * @return bool
     */
    public function getHasMore()
    {
        return $this->container['hasMore'];
    }

    /**
     * Sets hasMore
     *
     * @param bool $hasMore
     *
     * @return self
     */
    public function setHasMore($hasMore)
    {
        $this->container['hasMore'] = $hasMore;

        return $this;
    }

    /**
     * Gets nextCursor
     *
     * @return string
     */
    public function getNextCursor()
    {
        return $this->container['nextCursor'];
    }

    /**
     * Sets nextCursor
     *
     * @param string $nextCursor
     *
     * @return self
     */
    public function setNextCursor($nextCursor)
    {
        if (is_null($nextCursor)) {
            array_push($this->openAPINullablesSetToNull, 'nextCursor');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('nextCursor', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['nextCursor'] = $nextCursor;

        return $this;
    }

    /**
     * Gets previousCursor
     *
     * @return string
     */
    public function getPreviousCursor()
    {
        return $this->container['previousCursor'];
    }

    /**
     * Sets previousCursor
     *
     * @param string $previousCursor
     *
     * @return self
     */
    public function setPreviousCursor($previousCursor)
    {
        if (is_null($previousCursor)) {
            array_push($this->openAPINullablesSetToNull, 'previousCursor');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('previousCursor', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['previousCursor'] = $previousCursor;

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


