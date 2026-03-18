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

namespace Ansyori\Product360\Block\Product\View;

use Ansyori\Product360\Model\Product360MediaManager;
use Magento\Catalog\Block\Product\View\AbstractView;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\ArrayUtils;

/**
 * Frontend block for rendering product 360 viewer data.
 */
class Product360 extends AbstractView
{
    private Json $json;

    private ImageHelper $imageHelper;

    /**
     * Initialize class dependencies.
     *
     * @param \Magento\Catalog\Block\Product\Context $context
     * @param ArrayUtils $arrayUtils
     * @param Json $json
     * @param ImageHelper $imageHelper
     * @param array $data
     */
    public function __construct(
        \Magento\Catalog\Block\Product\Context $context,
        ArrayUtils $arrayUtils,
        Json $json,
        ImageHelper $imageHelper,
        array $data = []
    ) {
        parent::__construct($context, $arrayUtils, $data);
        $this->json = $json;
        $this->imageHelper = $imageHelper;
    }

    /**
     * Check whether current product has at least one active 360 frame.
     *
     * @return bool
     */
    public function hasFrames(): bool
    {
        return count($this->getFrames()) > 0;
    }

    /**
     * Return normalized frontend-ready frame collection.
     *
     * @return array<int, array<string, int|string>>
     */
    public function getFrames(): array
    {
        $product = $this->getProduct();
        $value = $product->getData(Product360MediaManager::ATTRIBUTE_CODE);

        if (is_string($value) && trim($value) !== '') {
            try {
                $value = $this->json->unserialize($value);
            } catch (\InvalidArgumentException $exception) {
                $value = null;
            }
        }

        if (!is_array($value) || empty($value['images']) || !is_array($value['images'])) {
            return [];
        }

        $images = array_values(array_filter(
            $value['images'],
            static fn(array $image): bool => empty($image['disabled']) && !empty($image['file'])
        ));

        usort(
            $images,
            static fn(array $left, array $right): int => ((int) ($left['position'] ?? 0) <=> (int) ($right['position'] ?? 0))
        );

        $frames = [];
        foreach ($images as $index => $image) {
            $frames[] = [
                'index' => $index,
                'label' => (string) ($image['label'] ?? ''),
                'url' => $this->imageHelper
                    ->init($product, 'product_page_image_medium')
                    ->setImageFile((string) $image['file'])
                    ->getUrl(),
            ];
        }

        return $frames;
    }

    /**
     * Return frames collection in JSON format.
     *
     * @return string
     */
    public function getFramesJson(): string
    {
        return $this->json->serialize($this->getFrames());
    }
}
