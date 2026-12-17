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
class Envelope implements ModelInterface, ArrayAccess, \JsonSerializable
{
    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'Envelope';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'id' => 'string',
        'title' => 'string',
        'status' => 'string',
        'sealFailure' => '\XipHub\XipSign\Sdk\Model\EnvelopeSealFailure',
        'sealedCopy' => '\XipHub\XipSign\Sdk\Model\EnvelopeSealedCopy',
        'routing' => 'string',
        'createdAt' => '\DateTime',
        'expiresAt' => '\DateTime',
        'documents' => '\XipHub\XipSign\Sdk\Model\EnvelopeDocumentsInner[]',
        'recipients' => '\XipHub\XipSign\Sdk\Model\EnvelopeRecipientsInner[]'
    ];

    /**
      * Array of property to format mappings. Used for (de)serialization
      *
      * @var string[]
      * @phpstan-var array<string, string|null>
      * @psalm-var array<string, string|null>
      */
    protected static $openAPIFormats = [
        'id' => null,
        'title' => null,
        'status' => null,
        'sealFailure' => null,
        'sealedCopy' => null,
        'routing' => null,
        'createdAt' => 'date-time',
        'expiresAt' => 'date-time',
        'documents' => null,
        'recipients' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'id' => false,
        'title' => false,
        'status' => false,
        'sealFailure' => true,
        'sealedCopy' => true,
        'routing' => false,
        'createdAt' => false,
        'expiresAt' => false,
        'documents' => false,
        'recipients' => false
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
        'id' => 'id',
        'title' => 'title',
        'status' => 'status',
        'sealFailure' => 'seal_failure',
        'sealedCopy' => 'sealed_copy',
        'routing' => 'routing',
        'createdAt' => 'created_at',
        'expiresAt' => 'expires_at',
        'documents' => 'documents',
        'recipients' => 'recipients'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'id' => 'setId',
        'title' => 'setTitle',
        'status' => 'setStatus',
        'sealFailure' => 'setSealFailure',
        'sealedCopy' => 'setSealedCopy',
        'routing' => 'setRouting',
        'createdAt' => 'setCreatedAt',
        'expiresAt' => 'setExpiresAt',
        'documents' => 'setDocuments',
        'recipients' => 'setRecipients'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'id' => 'getId',
        'title' => 'getTitle',
        'status' => 'getStatus',
        'sealFailure' => 'getSealFailure',
        'sealedCopy' => 'getSealedCopy',
        'routing' => 'getRouting',
        'createdAt' => 'getCreatedAt',
        'expiresAt' => 'getExpiresAt',
        'documents' => 'getDocuments',
        'recipients' => 'getRecipients'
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
        $this->setIfExists('id', $data ?? [], null);
        $this->setIfExists('title', $data ?? [], null);
        $this->setIfExists('status', $data ?? [], null);
        $this->setIfExists('sealFailure', $data ?? [], null);
        $this->setIfExists('sealedCopy', $data ?? [], null);
        $this->setIfExists('routing', $data ?? [], null);
        $this->setIfExists('createdAt', $data ?? [], null);
        $this->setIfExists('expiresAt', $data ?? [], null);
        $this->setIfExists('documents', $data ?? [], null);
        $this->setIfExists('recipients', $data ?? [], null);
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
                'Envelope'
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

        if ($this->container['id'] === null) {
            $invalidProperties[] = "'id' can't be null";
        }
        if ($this->container['title'] === null) {
            $invalidProperties[] = "'title' can't be null";
        }
        if ($this->container['status'] === null) {
            $invalidProperties[] = "'status' can't be null";
        }
        if ($this->container['sealFailure'] === null && !$this->isNullableSetToNull('sealFailure')) {
            $invalidProperties[] = "'sealFailure' is missing";
        }
        if ($this->container['sealedCopy'] === null && !$this->isNullableSetToNull('sealedCopy')) {
            $invalidProperties[] = "'sealedCopy' is missing";
        }
        if ($this->container['routing'] === null) {
            $invalidProperties[] = "'routing' can't be null";
        }
        if ($this->container['createdAt'] === null) {
            $invalidProperties[] = "'createdAt' can't be null";
        }
        if ($this->container['expiresAt'] === null) {
            $invalidProperties[] = "'expiresAt' can't be null";
        }
        if ($this->container['documents'] === null) {
            $invalidProperties[] = "'documents' can't be null";
        }
        if ($this->container['recipients'] === null) {
            $invalidProperties[] = "'recipients' can't be null";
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
     * Gets id
     *
     * @return string
     */
    public function getId()
    {
        return $this->container['id'];
    }

    /**
     * Sets id
     *
     * @param string $id
     *
     * @return self
     */
    public function setId($id)
    {
        $this->container['id'] = $id;

        return $this;
    }

    /**
     * Gets title
     *
     * @return string
     */
    public function getTitle()
    {
        return $this->container['title'];
    }

    /**
     * Sets title
     *
     * @param string $title
     *
     * @return self
     */
    public function setTitle($title)
    {
        $this->container['title'] = $title;

        return $this;
    }

    /**
     * Gets status
     *
     * @return string
     */
    public function getStatus()
    {
        return $this->container['status'];
    }

    /**
     * Sets status
     *
     * @param string $status
     *
     * @return self
     */
    public function setStatus($status)
    {
        $this->container['status'] = $status;

        return $this;
    }

    /**
     * Gets sealFailure
     *
     * @return \XipHub\XipSign\Sdk\Model\EnvelopeSealFailure
     */
    public function getSealFailure()
    {
        return $this->container['sealFailure'];
    }

    /**
     * Sets sealFailure
     *
     * @param \XipHub\XipSign\Sdk\Model\EnvelopeSealFailure $sealFailure
     *
     * @return self
     */
    public function setSealFailure($sealFailure)
    {
        if (is_null($sealFailure)) {
            array_push($this->openAPINullablesSetToNull, 'sealFailure');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('sealFailure', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['sealFailure'] = $sealFailure;

        return $this;
    }

    /**
     * Gets sealedCopy
     *
     * @return \XipHub\XipSign\Sdk\Model\EnvelopeSealedCopy
     */
    public function getSealedCopy()
    {
        return $this->container['sealedCopy'];
    }

    /**
     * Sets sealedCopy
     *
     * @param \XipHub\XipSign\Sdk\Model\EnvelopeSealedCopy $sealedCopy
     *
     * @return self
     */
    public function setSealedCopy($sealedCopy)
    {
        if (is_null($sealedCopy)) {
            array_push($this->openAPINullablesSetToNull, 'sealedCopy');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('sealedCopy', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['sealedCopy'] = $sealedCopy;

        return $this;
    }

    /**
     * Gets routing
     *
     * @return string
     */
    public function getRouting()
    {
        return $this->container['routing'];
    }

    /**
     * Sets routing
     *
     * @param string $routing
     *
     * @return self
     */
    public function setRouting($routing)
    {
        $this->container['routing'] = $routing;

        return $this;
    }

    /**
     * Gets createdAt
     *
     * @return \DateTime
     */
    public function getCreatedAt()
    {
        return $this->container['createdAt'];
    }

    /**
     * Sets createdAt
     *
     * @param \DateTime $createdAt
     *
     * @return self
     */
    public function setCreatedAt($createdAt)
    {
        $this->container['createdAt'] = $createdAt;

        return $this;
    }

    /**
     * Gets expiresAt
     *
     * @return \DateTime
     */
    public function getExpiresAt()
    {
        return $this->container['expiresAt'];
    }

    /**
     * Sets expiresAt
     *
     * @param \DateTime $expiresAt
     *
     * @return self
     */
    public function setExpiresAt($expiresAt)
    {
        $this->container['expiresAt'] = $expiresAt;

        return $this;
    }

    /**
     * Gets documents
     *
     * @return \XipHub\XipSign\Sdk\Model\EnvelopeDocumentsInner[]
     */
    public function getDocuments()
    {
        return $this->container['documents'];
    }

    /**
     * Sets documents
     *
     * @param \XipHub\XipSign\Sdk\Model\EnvelopeDocumentsInner[] $documents
     *
     * @return self
     */
    public function setDocuments($documents)
    {
        $this->container['documents'] = $documents;

        return $this;
    }

    /**
     * Gets recipients
     *
     * @return \XipHub\XipSign\Sdk\Model\EnvelopeRecipientsInner[]
     */
    public function getRecipients()
    {
        return $this->container['recipients'];
    }

    /**
     * Sets recipients
     *
     * @param \XipHub\XipSign\Sdk\Model\EnvelopeRecipientsInner[] $recipients
     *
     * @return self
     */
    public function setRecipients($recipients)
    {
        $this->container['recipients'] = $recipients;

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


