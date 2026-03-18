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

namespace Ansyori\Product360\Block\Adminhtml\Product\Helper\Form;

use Ansyori\Product360\Model\Product360MediaManager;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Context;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Admin product form gallery element for product 360 images.
 */
class Product360 extends \Magento\Catalog\Block\Adminhtml\Product\Helper\Form\Gallery
{
    private DataPersistorInterface $productDataPersistor;

    protected $htmlId = Product360MediaManager::ATTRIBUTE_CODE;

    protected $name = 'product[' . Product360MediaManager::ATTRIBUTE_CODE . ']';

    protected $image = 'product360_selection';

    /**
     * Initialize class dependencies.
     *
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param Registry $registry
     * @param \Magento\Framework\Data\Form $form
     * @param DataPersistorInterface $dataPersistor
     * @param array $data
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        Registry $registry,
        \Magento\Framework\Data\Form $form,
        DataPersistorInterface $dataPersistor,
        array $data = []
    ) {
        parent::__construct($context, $storeManager, $registry, $form, $data, $dataPersistor);
        $this->productDataPersistor = $dataPersistor;
    }

    /**
     * Return product 360 images from current product or persisted form data.
     *
     * @return array|null
     */
    public function getImages()
    {
        $images = $this->getDataObject()->getData(Product360MediaManager::ATTRIBUTE_CODE);
        if ($images === null) {
            $persistedData = (array) $this->productDataPersistor->get('catalog_product');
            $images = $persistedData['product'][Product360MediaManager::ATTRIBUTE_CODE] ?? null;
        }

        return is_array($images) ? $images : null;
    }

    /**
     * Return null because product 360 gallery does not map to media role attributes.
     *
     * @param string $type
     * @return string|null
     */
    public function getImageValue(string $type)
    {
        return null;
    }
}
