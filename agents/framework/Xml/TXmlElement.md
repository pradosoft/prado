# Xml/TXmlElement

### Directories
[framework](../INDEX.md) / [Xml](./INDEX.md) / **`TXmlElement`**

## Class Info
**Location:** `framework/Xml/TXmlElement.php`
**Namespace:** `Prado\Xml`
**Extends:** [`TComponent`](../TComponent.md)
**Implements:** `IteratorAggregate`, `ArrayAccess`, `Countable`
**Since:** 3.0 (XPath, cloning, ArrayAccess and DOM compatibility: 4.3.3)

## Overview
TXmlElement represents an XML element node. It provides properties for tag-name, attributes, and text content, along with methods for parent/child element relationships. The DOM-compatible members mimic `DOMNode`/`DOMElement`, and are the preferred way to access the tree. [`TXmlDocument`](./TXmlDocument.md) extends it; [`TXmlElementList`](./TXmlElementList.md) holds its children.

## Constants

| Constant | Value | Description |
|----------|-------|-------------|
| `SEARCH_ELEMENT` | `0` | Search only the direct children |
| `SEARCH_DEPTH_FIRST` | `1` | Depth-first search (top to bottom) |
| `SEARCH_BREADTH_FIRST` | `2` | Breadth-first search (level by level) |

## Constructor and Properties
```php
public function __construct($tagName)   // setTagName(); throws on null or empty
```

| Member | Description |
|---|---|
| `getParent()` / `setParent()` | Parent element (set by `TXmlElementList`) |
| `getTagName()` / `setTagName()` | Tag name; `setTagName()` throws `TInvalidDataTypeException` (`xmlelement_null_tag`) for null and `TInvalidDataValueException` (`xmlelement_empty_tag`) for `''`; `validateTagName()` (protected, @since 4.3.3) says whether the empty-name check applies (`TXmlDocument` returns false until its constructor finishes) |
| `getValue()` / `setValue()` | Text content, stored as string or null |
| `getAttributes()` | `TMap` of name => string value |
| `getHasAttribute()`, `hasAttribute($name)`, `getAttribute($name)`, `setAttribute($name, $value)`, `removeAttribute($name)` | Attribute access (`hasAttribute`/`removeAttribute` @since 4.3.3); `setAttribute()` coerces the value to string |
| `getElements()` | `TXmlElementList` of child elements (created on first access) |
| `getHasElement()`, `getElementAtIndex($index)` | Child presence; the child at an index or `null` |

## Search

- `getElementByTagName($tagName, $options = SEARCH_ELEMENT)`, `getElementsByTagName($tagName, $options, ?TList $results)` — first / all matching descendants, per the search mode.
- `getElementByAttribute($name, ?$value, $options)`, `getElementsByAttribute(...)` — match by attribute name and optional value (null value matches any).
- `getElementsAttrArrayByTagName($tagName)` — attribute arrays of the matching children (used by XML-to-PHP module configuration).

## XPath (@since 4.3.3)

`xpath(string $xpath): TList` returns the matching elements, in document order.

- The query runs on this element and its descendants with this element as the document element, so `/tag`, `.` and `//*` match this element as well.
- Namespaces: `insertInheritedNamespaces()` temporarily copies the ancestors' `xmlns` / `xmlns:prefix` declarations that this element lacks (nearest ancestor wins), so a prefix declared on an ancestor resolves; `registerXPathNamespaces()` registers every prefix in scope anywhere in the queried subtree with the `DOMXPath` (first declaration in document order wins). The default namespace has no XPath 1.0 prefix and is not registered.
- Matching works by temporarily adding internal `prado-xml-id-*` attributes (`insertPradoXmlId()`); a `finally` removes them and the borrowed namespace attributes, even when the query throws. `toString()` omits the internal attributes by default.

## ArrayAccess

```php
$element['attribute'] = 'value';        // string offset: attribute
$child = $element[0];                   // int (or numeric-string) offset: child element
$element[] = new TXmlElement('child');  // null offset with a TXmlElement: append child
$element[] = 'text';                    // null offset with other: set the value
$element[null];                         // the value
isset($element[null]);                  // value is neither null nor ''
```

`normalizeOffset()` (protected, @since 4.3.3): `null` stays null; an `int`, or a string that validates as an integer (`'2'`), is a child index; any other string is an attribute name; a `\Stringable` is converted to its string and normalized as such; any other type throws `TInvalidDataTypeException` (`xmlelement_offset_invalid`). `offsetGet()` of an int on an element with no children throws `TInvalidDataValueException` (`list_index_invalid`); an unknown attribute reads as `null`. `offsetUnset()` removes the value, the child, or the attribute, per the offset kind. `count()`/`getCount()` is the number of child elements, and `getIterator()` iterates the children.

## Serialization and Cloning

- `toString(int $indent = 0, bool $excludeInternalId = true)` renders indented XML (four spaces per level); attribute values and text are entity-encoded; an element with no children and a null or empty value is rendered self-closing (`<a />`). `__toString()` calls it.
- `__clone()` (@since 4.3.3) deep-clones attributes and children and detaches the clone from its parent.

## DOM Compatibility (@since 4.3.3)

`getNodeName()`, `getNodeValue()`/`setNodeValue()`, `getNodeType()` (`XML_ELEMENT_NODE`; the document returns `XML_DOCUMENT_NODE`), `getParentElement()`, `getChildNodes()`, `getFirstChild()`, `getLastChild()`, `getPreviousSibling()`, `getNextSibling()`, `hasChildNodes()`, `getFirstElementChild()`, `getLastElementChild()`, `childElementCount()`, `getPreviousElementSibling()`, `getNextElementSibling()`. Only elements are nodes: text, comments and CDATA are not represented, and `Value` is the element's text.

## Change Log

- 4.3.3 — `xpath()` resolves namespace prefixes declared on an ancestor or on a descendant, matches the context element itself, and cleans up its temporary attributes when the query throws.
- 4.3.3 — ArrayAccess normalizes offsets in one place: a numeric string is a child index, a `\Stringable` is its string, other types throw `TInvalidDataTypeException`; `isset($e[null])` reflects the rendered value.
- 4.3.3 — `getElementsByTagName()` breadth-first search reads `getTagName()` (a subclass override applies); `getPreviousElementSibling()` and `getNextElementSibling()` treat an unfound index (-1) correctly.
