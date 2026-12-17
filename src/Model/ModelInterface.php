<?php
/**
 * XipSign API
 *
 * The version of the OpenAPI document: 2026-09-26
 */

namespace XipHub\XipSign\Sdk\Model;

/**
 * Interface abstracting model access.
 */
interface ModelInterface
{
    /**
     * The original name of the model.
     *
     * @return string
     */
    public function getModelName();

    /**
     * Array of property to type mappings.
     *
     * @return array
     */
    public static function openAPITypes();

    /**
     * Array of property to format mappings.
     *
     * @return array
     */
    public static function openAPIFormats();

    /**
     * Array of attributes where the key is the local name, and the value is the original name
     *
     * @return array
     */
    public static function attributeMap();

    /**
     * Array of attributes to setter functions
     *
     * @return array
     */
    public static function setters();

    /**
     * Array of attributes to getter functions
     *
     * @return array
     */
    public static function getters();

    /**
     * Names each required member the model doesn't hold.
     *
     * @return string[]
     */
    public function listInvalidProperties();

    /**
     * Whether the model holds each of its required members.
     *
     * @return bool
     */
    public function valid();

    /**
     * Checks if a property is nullable
     */
    public static function isNullable(string $property): bool;

    /**
     * Checks if a nullable property is set to null.
     */
    public function isNullableSetToNull(string $property): bool;
}
