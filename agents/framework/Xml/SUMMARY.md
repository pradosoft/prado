# Xml/SUMMARY.md

DOM-compatible XML document and element manipulation for configuration parsing, template processing, and XML handling.

## Classes

- **`TXmlDocument`** — Extends `TXmlElement` that loads through `DOMDocument`; properties `Version`, `Encoding`; methods: `loadFromFile($file)`, `loadFromString($string)`, `saveToFile($file)`, `saveToString()` (also `__toString()`).

- **`TXmlElement`** — Represents a single XML element with `TagName`, `Value`, `Attributes` (`TMap`), `Elements` (`TXmlElementList`), `Parent`, `xpath($xpath)` (returns a `TList` of elements), and DOM-style accessors; implements `ArrayAccess`, `Countable`, `IteratorAggregate`.

- **`TXmlElementList`** — `TList` subclass holding child `TXmlElement` objects; maintains `Parent` references and rejects circular inserts (`xmlelementlist_circular_insert`).
