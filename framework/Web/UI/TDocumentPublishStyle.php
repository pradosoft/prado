<?php

/**
 * TDocumentPublishStyle class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\UI;

/**
 * TDocumentPublishStyle class.
 *
 * The enumerable type for {@see TDocumentPage::setPublishStyle() TDocumentPage.PublishStyle}:
 * how a document references the files its template publishes with `<%~ file %>`
 * and {@see TControl::publishAsset()}.
 *
 * | Value | Reference |
 * |-------|-----------|
 * | `Url` | the asset manager URL under {@see TDocumentPage::getAbsoluteUrl() AbsoluteUrl} |
 * | `Embed` | a `data:` URI holding the file |
 *
 * A subclass of {@see TDocumentPage} adds values with a subclass of this enum,
 * returned by {@see TDocumentPage::getPublishStyleClass()}.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
class TDocumentPublishStyle extends \Prado\TEnumerable
{
	public const Url = 'Url';
	public const Embed = 'Embed';
}
