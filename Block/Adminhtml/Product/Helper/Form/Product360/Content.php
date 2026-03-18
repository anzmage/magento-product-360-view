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

namespace Ansyori\Product360\Block\Adminhtml\Product\Helper\Form\Product360;

use Ansyori\Product360\Model\Product360MediaManager;

/**
 * Product 360 gallery content block for Magento product form.
 */
class Content extends \Magento\Catalog\Block\Adminhtml\Product\Helper\Form\Gallery\Content
{
    protected $_template = 'Ansyori_Product360::catalog/product/helper/product360/gallery.phtml';

    /**
     * Return pseudo image type configuration required by Magento gallery widget.
     *
     * @return array
     */
    public function getImageTypes()
    {
        $selectedFrame = 'no_selection';
        $images = $this->getElement()->getImages();

        if (is_array($images) && !empty($images['images'])) {
            foreach ($images['images'] as $image) {
                if (empty($image['removed']) && !empty($image['file'])) {
                    $selectedFrame = (string) $image['file'];
                    break;
                }
            }
        }

        return [
            'image' => [
                'code' => 'image',
                'value' => $selectedFrame,
                'label' => (string) __('Frame'),
                'scope' => '',
                'name' => 'product[' . Product360MediaManager::ATTRIBUTE_CODE . '][selection]',
            ],
        ];
    }

    /**
     * Return empty media attributes because 360 gallery does not manage image roles.
     *
     * @return array
     */
    public function getMediaAttributes()
    {
        return [];
    }
}
