# Web/UI/WebControls/TXmlTransform

### Directories
[framework](../../../INDEX.md) / [Web](../../INDEX.md) / [UI](../INDEX.md) / [WebControls](./INDEX.md) / **`TXmlTransform`**

## Class Info
**Location:** `framework/Web/UI/WebControls/TXmlTransform.php`
**Namespace:** `Prado\Web\UI\WebControls`

## Overview
TXmlTransform uses PHP's XSL extension to perform XSL transformations. It transforms XML documents using XSL stylesheets.

## Key Properties/Methods

- `getTransformPath()` / `setTransformPath($value)` - Path to XSL stylesheet
- `getTransformContent()` / `setTransformContent($value)` - XSL stylesheet as string
- `getDocumentPath()` / `setDocumentPath($value)` - Path to XML document
- `getDocumentContent()` / `setDocumentContent($value)` - XML data as string
- `TransformPath` / `DocumentPath` take a namespace path (resolved with `.xsl`/`.xml` extensions); an unresolvable path throws
- `getParameters()` - Returns TAttributeCollection of transformation parameters
- `render($writer)` - Performs XSL transformation and writes output

## See Also

- [TControl](../TControl.md)

## Change Log

- 4.3.3 — The `xmltransform_transformpath_invalid` and `xmltransform_documentpath_invalid` exceptions report the given path instead of an empty value.
