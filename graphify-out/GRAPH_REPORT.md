# Graph Report - m2-catalog-product-feed  (2026-12-29)

## Corpus Check
- 93 files · ~31,401 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 38 file(s) not represented in the graph (top: .csv 24, .xml 11, (none) 2)

## Summary
- 744 nodes · 1486 edges · 41 communities (13 shown, 28 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 33 edges (avg confidence: 0.86)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `24c74134`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ChangeLog
- FeedFile
- DeltaTask
- AbstractCustom
- require
- Converter
- Base
- Simple
- Rows
- Attribute
- Adminhtml/Attribute/Grid.php
- IIntegration
- CustomFieldsTest.php
- CustomFieldsTest
- FeWeDev\Base\Variables
- DeltaTest.php
- Changelog
- Attribute
- Data
- Base
- Collection
- Magento\Framework\Exception\LocalizedException
- ci.yml
- Full
- DataTest
- SimpleTest
- .createTask
- Custom
- Infrangible Catalog Product Feed
- Magento\Framework\Model\ResourceModel\Db\AbstractDb
- ProductUrlWithKey.php
- SimpleTest.php
- ExportValidation
- CategoryNames
- CategoryUrls
- Availability
- ProductCategoryUrls
- ProductId

## God Nodes (most connected - your core abstractions)
1. `AbstractCustom` - 47 edges
2. `Base` - 37 edges
3. `Base` - 37 edges
4. `ChangeLog` - 36 edges
5. `IIntegration` - 31 edges
6. `FeedFile` - 30 edges
7. `Rows` - 29 edges
8. `Attribute` - 27 edges
9. `Custom` - 26 edges
10. `Simple` - 22 edges

## Surprising Connections (you probably didn't know these)
- `Breaking changes` --references--> `ProductUrlWithKey`  [INFERRED]
  CHANGELOG.md → src/Model/Attribute/Custom/ProductUrlWithKey.php
- `ChangeLog` --references--> `Data`  [EXTRACTED]
  src/Helper/ChangeLog.php → src/Helper/Data.php
- `Base` --references--> `ChangeLog`  [EXTRACTED]
  src/Task/Base.php → src/Helper/ChangeLog.php
- `AbstractCustom` --references--> `Custom`  [EXTRACTED]
  src/Model/Attribute/Custom/AbstractCustom.php → src/Helper/Custom.php
- `Base` --references--> `Custom`  [EXTRACTED]
  src/Model/Integration/Base.php → src/Helper/Custom.php

## Import Cycles
- None detected.

## Communities (41 total, 28 thin omitted)

### Community 0 - "ChangeLog"
Cohesion: 0.06
Nodes (10): Breaking changes, ChangeLog, ProductState, Product, FeedAttributes, ChangeLogTest, {closure#2}(), {closure#3}() (+2 more)

### Community 1 - "FeedFile"
Cohesion: 0.06
Nodes (5): FeedUrl, FeedFile, {closure#2}(), FeedFileTest, TextFeedFile

### Community 2 - "DeltaTask"
Cohesion: 0.07
Nodes (12): Delta, Full, Delta, Full, Cron, Execution, Cron, Execution (+4 more)

### Community 3 - "AbstractCustom"
Cohesion: 0.06
Nodes (9): AbstractCustom, AdditionalImageUrls, FinalPrice, ImageUrl, PriceCurrency, SmallImageUrl, SpecialPrice, SpecialPriceCurrency (+1 more)

### Community 4 - "require"
Cohesion: 0.06
Nodes (35): authors, autoload, files, psr-4, description, homepage, keywords, license (+27 more)

### Community 5 - "Converter"
Cohesion: 0.09
Nodes (6): Converter, Custom, Reader, SchemaLocator, ValidationState, ConverterTest

### Community 9 - "Attribute"
Cohesion: 0.09
Nodes (8): Add, Delete, Edit, Grid, Index, MassDelete, Save, Attribute

### Community 10 - "Adminhtml/Attribute/Grid.php"
Cohesion: 0.14
Nodes (3): Form, Grid, Custom

### Community 12 - "CustomFieldsTest.php"
Cohesion: 0.09
Nodes (5): FinalPriceCurrency, ParentSku, Price, ProductUrl, StockQty

### Community 13 - "CustomFieldsTest"
Cohesion: 0.15
Nodes (3): CustomTest, CustomFieldsTest, FeedFieldsTest

### Community 16 - "Changelog"
Cohesion: 0.12
Nodes (16): 2.0.0, 2.0.1, 2.0.2, 2.1.0, 2.2.0, Added, Added, Added (+8 more)

### Community 22 - "ci.yml"
Cohesion: 0.18
Nodes (10): jobs, module, uses, name, on, pull_request, push, permissions (+2 more)

### Community 28 - "Infrangible Catalog Product Feed"
Cohesion: 0.22
Nodes (8): Configuration, Exports, Feed attributes, Infrangible Catalog Product Feed, Installation, Integrations, License, Requirements

## Knowledge Gaps
- **28 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `AbstractCustom` connect `AbstractCustom` to `ChangeLog`, `CategoryNames`, `CategoryUrls`, `Availability`, `ProductCategoryUrls`, `Base`, `ProductId`, `CustomFieldsTest.php`, `CustomFieldsTest`, `FeWeDev\Base\Variables`, `Data`, `Collection`, `Custom`, `ProductUrlWithKey.php`, `SimpleTest.php`?**
  _High betweenness centrality (0.142) - this node is a cross-community bridge._
- **Should `ChangeLog` be split into smaller, more focused modules?**
  _Cohesion score 0.0625694187338023 - nodes in this community are weakly interconnected._
- **Why does `Base` connect `Base` to `ChangeLog`, `DeltaTask`, `IIntegration`, `FeWeDev\Base\Variables`, `DeltaTest.php`, `Data`, `Full`, `.createTask`?**
  _High betweenness centrality (0.110) - this node is a cross-community bridge._
- **Should `FeedFile` be split into smaller, more focused modules?**
  _Cohesion score 0.06203007518796992 - nodes in this community are weakly interconnected._
- **Why does `Base` connect `Base` to `Simple`, `IIntegration`, `FeWeDev\Base\Variables`, `Attribute`, `Collection`, `Custom`?**
  _High betweenness centrality (0.090) - this node is a cross-community bridge._
- **Should `DeltaTask` be split into smaller, more focused modules?**
  _Cohesion score 0.07171717171717172 - nodes in this community are weakly interconnected._
- **Should `AbstractCustom` be split into smaller, more focused modules?**
  _Cohesion score 0.06258890469416785 - nodes in this community are weakly interconnected._