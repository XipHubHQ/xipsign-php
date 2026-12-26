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
class SigningRequest implements ModelInterface, ArrayAccess, \JsonSerializable
{
    use \XipHub\XipSign\Sdk\Unprinted;

    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'SigningRequest';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'envelope' => '\XipHub\XipSign\Sdk\Model\SigningRequestEnvelope',
        'sender' => '\XipHub\XipSign\Sdk\Model\SigningRequestSender',
        'recipient' => '\XipHub\XipSign\Sdk\Model\SigningRequestRecipient',
        'fields' => '\XipHub\XipSign\Sdk\Model\SigningRequestFieldsInner[]',
        'documents' => '\XipHub\XipSign\Sdk\Model\SigningRequestDocumentsInner[]',
        'filled' => '\XipHub\XipSign\Sdk\Model\SigningRequestFilledInner[]'
    ];

    /**
      * Array of property to format mappings. Used for (de)serialization
      *
      * @var string[]
      * @phpstan-var array<string, string|null>
      * @psalm-var array<string, string|null>
      */
    protected static $openAPIFormats = [
        'envelope' => null,
        'sender' => null,
        'recipient' => null,
        'fields' => null,
        'documents' => null,
        'filled' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'envelope' => false,
        'sender' => false,
        'recipient' => false,
        'fields' => false,
        'documents' => false,
        'filled' => false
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
        'envelope' => 'envelope',
        'sender' => 'sender',
        'recipient' => 'recipient',
        'fields' => 'fields',
        'documents' => 'documents',
        'filled' => 'filled'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'envelope' => 'setEnvelope',
        'sender' => 'setSender',
        'recipient' => 'setRecipient',
        'fields' => 'setFields',
        'documents' => 'setDocuments',
        'filled' => 'setFilled'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'envelope' => 'getEnvelope',
        'sender' => 'getSender',
        'recipient' => 'getRecipient',
        'fields' => 'getFields',
        'documents' => 'getDocuments',
        'filled' => 'getFilled'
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
        $this->setIfExists('envelope', $data ?? [], null);
        $this->setIfExists('sender', $data ?? [], null);
        $this->setIfExists('recipient', $data ?? [], null);
        $this->setIfExists('fields', $data ?? [], null);
        $this->setIfExists('documents', $data ?? [], null);
        $this->setIfExists('filled', $data ?? [], null);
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
                'SigningRequest'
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

        if ($this->container['envelope'] === null) {
            $invalidProperties[] = "'envelope' can't be null";
        }
        if ($this->container['sender'] === null) {
            $invalidProperties[] = "'sender' can't be null";
        }
        if ($this->container['recipient'] === null) {
            $invalidProperties[] = "'recipient' can't be null";
        }
        if ($this->container['fields'] === null) {
            $invalidProperties[] = "'fields' can't be null";
        }
        if ($this->container['documents'] === null) {
            $invalidProperties[] = "'documents' can't be null";
        }
        if ($this->container['filled'] === null) {
            $invalidProperties[] = "'filled' can't be null";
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
     * Gets envelope
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestEnvelope
     */
    public function getEnvelope()
    {
        return $this->container['envelope'];
    }

    /**
     * Sets envelope
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestEnvelope $envelope
     *
     * @return self
     */
    public function setEnvelope($envelope)
    {
        $this->container['envelope'] = $envelope;

        return $this;
    }

    /**
     * Gets sender
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestSender
     */
    public function getSender()
    {
        return $this->container['sender'];
    }

    /**
     * Sets sender
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestSender $sender
     *
     * @return self
     */
    public function setSender($sender)
    {
        $this->container['sender'] = $sender;

        return $this;
    }

    /**
     * Gets recipient
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestRecipient
     */
    public function getRecipient()
    {
        return $this->container['recipient'];
    }

    /**
     * Sets recipient
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestRecipient $recipient
     *
     * @return self
     */
    public function setRecipient($recipient)
    {
        $this->container['recipient'] = $recipient;

        return $this;
    }

    /**
     * Gets fields
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestFieldsInner[]
     */
    public function getFields()
    {
        return $this->container['fields'];
    }

    /**
     * Sets fields
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestFieldsInner[] $fields
     *
     * @return self
     */
    public function setFields($fields)
    {
        $this->container['fields'] = $fields;

        return $this;
    }

    /**
     * Gets documents
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestDocumentsInner[]
     */
    public function getDocuments()
    {
        return $this->container['documents'];
    }

    /**
     * Sets documents
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestDocumentsInner[] $documents
     *
     * @return self
     */
    public function setDocuments($documents)
    {
        $this->container['documents'] = $documents;

        return $this;
    }

    /**
     * Gets filled
     *
     * @return \XipHub\XipSign\Sdk\Model\SigningRequestFilledInner[]
     */
    public function getFilled()
    {
        return $this->container['filled'];
    }

    /**
     * Sets filled
     *
     * @param \XipHub\XipSign\Sdk\Model\SigningRequestFilledInner[] $filled
     *
     * @return self
     */
    public function setFilled($filled)
    {
        $this->container['filled'] = $filled;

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
     * Gets a header-safe presentation of the object
     *
     * @return string
     */
    public function toHeaderValue()
    {
        return json_encode(ObjectSerializer::sanitizeForSerialization($this));
    }
}


