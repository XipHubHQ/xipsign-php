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
class EnvelopeRecipientsInner implements ModelInterface, ArrayAccess, \JsonSerializable
{
    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'Envelope_recipients_inner';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'id' => 'string',
        'order' => 'int',
        'name' => 'string',
        'email' => 'string',
        'role' => 'string',
        'hostEmail' => 'string',
        'status' => 'string',
        'signedAt' => '\DateTime',
        'approvedAt' => '\DateTime',
        'declinedAt' => '\DateTime',
        'declineReason' => 'string',
        'handedOffAt' => '\DateTime',
        'handedOffTo' => 'string'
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
        'order' => 'int64',
        'name' => null,
        'email' => 'email',
        'role' => null,
        'hostEmail' => 'email',
        'status' => null,
        'signedAt' => 'date-time',
        'approvedAt' => 'date-time',
        'declinedAt' => 'date-time',
        'declineReason' => null,
        'handedOffAt' => 'date-time',
        'handedOffTo' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'id' => false,
        'order' => false,
        'name' => false,
        'email' => false,
        'role' => false,
        'hostEmail' => true,
        'status' => false,
        'signedAt' => true,
        'approvedAt' => true,
        'declinedAt' => true,
        'declineReason' => true,
        'handedOffAt' => true,
        'handedOffTo' => true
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
        'order' => 'order',
        'name' => 'name',
        'email' => 'email',
        'role' => 'role',
        'hostEmail' => 'host_email',
        'status' => 'status',
        'signedAt' => 'signed_at',
        'approvedAt' => 'approved_at',
        'declinedAt' => 'declined_at',
        'declineReason' => 'decline_reason',
        'handedOffAt' => 'handed_off_at',
        'handedOffTo' => 'handed_off_to'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'id' => 'setId',
        'order' => 'setOrder',
        'name' => 'setName',
        'email' => 'setEmail',
        'role' => 'setRole',
        'hostEmail' => 'setHostEmail',
        'status' => 'setStatus',
        'signedAt' => 'setSignedAt',
        'approvedAt' => 'setApprovedAt',
        'declinedAt' => 'setDeclinedAt',
        'declineReason' => 'setDeclineReason',
        'handedOffAt' => 'setHandedOffAt',
        'handedOffTo' => 'setHandedOffTo'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'id' => 'getId',
        'order' => 'getOrder',
        'name' => 'getName',
        'email' => 'getEmail',
        'role' => 'getRole',
        'hostEmail' => 'getHostEmail',
        'status' => 'getStatus',
        'signedAt' => 'getSignedAt',
        'approvedAt' => 'getApprovedAt',
        'declinedAt' => 'getDeclinedAt',
        'declineReason' => 'getDeclineReason',
        'handedOffAt' => 'getHandedOffAt',
        'handedOffTo' => 'getHandedOffTo'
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
        $this->setIfExists('order', $data ?? [], null);
        $this->setIfExists('name', $data ?? [], null);
        $this->setIfExists('email', $data ?? [], null);
        $this->setIfExists('role', $data ?? [], null);
        $this->setIfExists('hostEmail', $data ?? [], null);
        $this->setIfExists('status', $data ?? [], null);
        $this->setIfExists('signedAt', $data ?? [], null);
        $this->setIfExists('approvedAt', $data ?? [], null);
        $this->setIfExists('declinedAt', $data ?? [], null);
        $this->setIfExists('declineReason', $data ?? [], null);
        $this->setIfExists('handedOffAt', $data ?? [], null);
        $this->setIfExists('handedOffTo', $data ?? [], null);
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
                'EnvelopeRecipientsInner'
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
        if ($this->container['order'] === null) {
            $invalidProperties[] = "'order' can't be null";
        }
        if ($this->container['name'] === null) {
            $invalidProperties[] = "'name' can't be null";
        }
        if ($this->container['email'] === null) {
            $invalidProperties[] = "'email' can't be null";
        }
        if ($this->container['role'] === null) {
            $invalidProperties[] = "'role' can't be null";
        }
        if ($this->container['hostEmail'] === null && !$this->isNullableSetToNull('hostEmail')) {
            $invalidProperties[] = "'hostEmail' is missing";
        }
        if ($this->container['status'] === null) {
            $invalidProperties[] = "'status' can't be null";
        }
        if ($this->container['signedAt'] === null && !$this->isNullableSetToNull('signedAt')) {
            $invalidProperties[] = "'signedAt' is missing";
        }
        if ($this->container['approvedAt'] === null && !$this->isNullableSetToNull('approvedAt')) {
            $invalidProperties[] = "'approvedAt' is missing";
        }
        if ($this->container['declinedAt'] === null && !$this->isNullableSetToNull('declinedAt')) {
            $invalidProperties[] = "'declinedAt' is missing";
        }
        if ($this->container['declineReason'] === null && !$this->isNullableSetToNull('declineReason')) {
            $invalidProperties[] = "'declineReason' is missing";
        }
        if ($this->container['handedOffAt'] === null && !$this->isNullableSetToNull('handedOffAt')) {
            $invalidProperties[] = "'handedOffAt' is missing";
        }
        if ($this->container['handedOffTo'] === null && !$this->isNullableSetToNull('handedOffTo')) {
            $invalidProperties[] = "'handedOffTo' is missing";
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
     * Gets order
     *
     * @return int
     */
    public function getOrder()
    {
        return $this->container['order'];
    }

    /**
     * Sets order
     *
     * @param int $order
     *
     * @return self
     */
    public function setOrder($order)
    {
        $this->container['order'] = $order;

        return $this;
    }

    /**
     * Gets name
     *
     * @return string
     */
    public function getName()
    {
        return $this->container['name'];
    }

    /**
     * Sets name
     *
     * @param string $name
     *
     * @return self
     */
    public function setName($name)
    {
        $this->container['name'] = $name;

        return $this;
    }

    /**
     * Gets email
     *
     * @return string
     */
    public function getEmail()
    {
        return $this->container['email'];
    }

    /**
     * Sets email
     *
     * @param string $email
     *
     * @return self
     */
    public function setEmail($email)
    {
        $this->container['email'] = $email;

        return $this;
    }

    /**
     * Gets role
     *
     * @return string
     */
    public function getRole()
    {
        return $this->container['role'];
    }

    /**
     * Sets role
     *
     * @param string $role
     *
     * @return self
     */
    public function setRole($role)
    {
        $this->container['role'] = $role;

        return $this;
    }

    /**
     * Gets hostEmail
     *
     * @return string
     */
    public function getHostEmail()
    {
        return $this->container['hostEmail'];
    }

    /**
     * Sets hostEmail
     *
     * @param string $hostEmail
     *
     * @return self
     */
    public function setHostEmail($hostEmail)
    {
        if (is_null($hostEmail)) {
            array_push($this->openAPINullablesSetToNull, 'hostEmail');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('hostEmail', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['hostEmail'] = $hostEmail;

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
     * Gets signedAt
     *
     * @return \DateTime
     */
    public function getSignedAt()
    {
        return $this->container['signedAt'];
    }

    /**
     * Sets signedAt
     *
     * @param \DateTime $signedAt
     *
     * @return self
     */
    public function setSignedAt($signedAt)
    {
        if (is_null($signedAt)) {
            array_push($this->openAPINullablesSetToNull, 'signedAt');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('signedAt', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['signedAt'] = $signedAt;

        return $this;
    }

    /**
     * Gets approvedAt
     *
     * @return \DateTime
     */
    public function getApprovedAt()
    {
        return $this->container['approvedAt'];
    }

    /**
     * Sets approvedAt
     *
     * @param \DateTime $approvedAt
     *
     * @return self
     */
    public function setApprovedAt($approvedAt)
    {
        if (is_null($approvedAt)) {
            array_push($this->openAPINullablesSetToNull, 'approvedAt');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('approvedAt', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['approvedAt'] = $approvedAt;

        return $this;
    }

    /**
     * Gets declinedAt
     *
     * @return \DateTime
     */
    public function getDeclinedAt()
    {
        return $this->container['declinedAt'];
    }

    /**
     * Sets declinedAt
     *
     * @param \DateTime $declinedAt
     *
     * @return self
     */
    public function setDeclinedAt($declinedAt)
    {
        if (is_null($declinedAt)) {
            array_push($this->openAPINullablesSetToNull, 'declinedAt');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('declinedAt', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['declinedAt'] = $declinedAt;

        return $this;
    }

    /**
     * Gets declineReason
     *
     * @return string
     */
    public function getDeclineReason()
    {
        return $this->container['declineReason'];
    }

    /**
     * Sets declineReason
     *
     * @param string $declineReason
     *
     * @return self
     */
    public function setDeclineReason($declineReason)
    {
        if (is_null($declineReason)) {
            array_push($this->openAPINullablesSetToNull, 'declineReason');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('declineReason', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['declineReason'] = $declineReason;

        return $this;
    }

    /**
     * Gets handedOffAt
     *
     * @return \DateTime
     */
    public function getHandedOffAt()
    {
        return $this->container['handedOffAt'];
    }

    /**
     * Sets handedOffAt
     *
     * @param \DateTime $handedOffAt
     *
     * @return self
     */
    public function setHandedOffAt($handedOffAt)
    {
        if (is_null($handedOffAt)) {
            array_push($this->openAPINullablesSetToNull, 'handedOffAt');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('handedOffAt', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['handedOffAt'] = $handedOffAt;

        return $this;
    }

    /**
     * Gets handedOffTo
     *
     * @return string
     */
    public function getHandedOffTo()
    {
        return $this->container['handedOffTo'];
    }

    /**
     * Sets handedOffTo
     *
     * @param string $handedOffTo
     *
     * @return self
     */
    public function setHandedOffTo($handedOffTo)
    {
        if (is_null($handedOffTo)) {
            array_push($this->openAPINullablesSetToNull, 'handedOffTo');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('handedOffTo', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['handedOffTo'] = $handedOffTo;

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


