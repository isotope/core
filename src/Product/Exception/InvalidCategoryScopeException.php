<?php

declare(strict_types=1);

namespace Isotope\CoreBundle\Product\Exception;

use Contao\ContentModel;
use Isotope\CoreBundle\Exception\RuntimeException;

class InvalidCategoryScopeException extends RuntimeException
{
    private ContentModel|null $contentModel = null;

    public function __construct(string $scope)
    {
        $message = 'Unable to determine categories for scope "'.$scope.'"';

        if (null !== $this->contentModel) {
            $message .= \sprintf(' for content element ID %s (type "%s")', $this->contentModel->id, $this->contentModel->type);
        }

        parent::__construct($message);
    }

    public function setContentModel(ContentModel $contentModel): self
    {
        $this->contentModel = $contentModel;

        return $this;
    }
}
