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

namespace Ansyori\Product360\Setup\Patch\Data;

use Ansyori\Product360\Model\Product\Attribute\Backend\Product360Images;
use Ansyori\Product360\Model\Product360MediaManager;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Add product attribute used to store product 360 image frames.
 */
class AddProduct360Attribute implements DataPatchInterface
{
    private ModuleDataSetupInterface $moduleDataSetup;

    private EavSetupFactory $eavSetupFactory;

    /**
     * Initialize class dependencies.
     *
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        EavSetupFactory $eavSetupFactory
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * Apply setup patch.
     *
     * @return static
     */
    public function apply(): static
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $attributeCode = Product360MediaManager::ATTRIBUTE_CODE;
        $entityType = Product::ENTITY;
        $entityTypeId = $eavSetup->getEntityTypeId($entityType);

        if (!$eavSetup->getAttributeId($entityType, $attributeCode)) {
            $eavSetup->addAttribute(
                $entityType,
                $attributeCode,
                [
                    'type' => 'text',
                    'label' => 'Product Images 360 view',
                    'input' => 'text',
                    'backend' => Product360Images::class,
                    'required' => false,
                    'sort_order' => 999,
                    'global' => ScopedAttributeInterface::SCOPE_GLOBAL,
                    'visible' => false,
                    'user_defined' => false,
                    'searchable' => false,
                    'filterable' => false,
                    'comparable' => false,
                    'visible_on_front' => false,
                    'used_in_product_listing' => false,
                    'unique' => false,
                ]
            );
        }

        $attributeId = (int) $eavSetup->getAttributeId($entityType, $attributeCode);
        foreach ($eavSetup->getAllAttributeSetIds($entityTypeId) as $attributeSetId) {
            $groupId = $eavSetup->getDefaultAttributeGroupId($entityTypeId, (int) $attributeSetId);
            $eavSetup->addAttributeToSet($entityTypeId, (int) $attributeSetId, (int) $groupId, $attributeId);
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * Return patch dependencies.
     *
     * @return array
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Return patch aliases.
     *
     * @return array
     */
    public function getAliases(): array
    {
        return [];
    }
}
