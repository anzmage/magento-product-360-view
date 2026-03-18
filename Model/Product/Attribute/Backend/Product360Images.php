<?php
/**
 * Copyright (c) 2026 Ansyori
 */

/**
 * @category Ansyori
 * @package Ansyori_Product360
 * @license MIT
 *
 * @author Ansyori <ansyori@kemana.com>
 */

declare(strict_types=1);

namespace Ansyori\Product360\Model\Product\Attribute\Backend;

use Ansyori\Product360\Model\Product360MediaManager;
use Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend;

/**
 * Backend model for serializing and hydrating product 360 image data.
 */
class Product360Images extends AbstractBackend
{
    private Product360MediaManager $mediaManager;

    /**
     * Initialize class dependencies.
     *
     * @param Product360MediaManager $mediaManager
     */
    public function __construct(Product360MediaManager $mediaManager)
    {
        $this->mediaManager = $mediaManager;
    }

    /**
     * Hydrate stored JSON value after product load.
     *
     * @param \Magento\Framework\DataObject $object
     * @return static
     */
    public function afterLoad($object): static
    {
        $attributeCode = $this->getAttribute()->getAttributeCode();
        $value = $object->getData($attributeCode);

        $object->setData($attributeCode, $this->mediaManager->decode($value));

        return $this;
    }

    /**
     * Serialize product 360 data before product save.
     *
     * @param \Magento\Framework\DataObject $object
     * @return static
     */
    public function beforeSave($object): static
    {
        $attributeCode = $this->getAttribute()->getAttributeCode();
        $encodedValue = $this->mediaManager->encodeForStorage($object->getData($attributeCode));

        $object->setData($attributeCode, $encodedValue);

        return parent::beforeSave($object);
    }

    /**
     * Always return valid because UI-level validation is handled elsewhere.
     *
     * @param \Magento\Framework\DataObject $object
     * @return bool
     */
    public function validate($object): bool
    {
        return true;
    }

    /**
     * Rehydrate in-memory product data after save for subsequent block usage.
     *
     * @param \Magento\Framework\DataObject $object
     * @return static
     */
    public function afterSave($object): static
    {
        $attributeCode = $this->getAttribute()->getAttributeCode();
        $storedValue = $object->getData($attributeCode);

        $object->setData($attributeCode, $this->mediaManager->decode($storedValue));

        return parent::afterSave($object);
    }
}
