# FoodData Central data types

FoodData Central holds five kinds of food data. Pass one or more of these names as `dataType` when you search.

| `dataType` | What it is | Where the numbers come from | Updated |
|---|---|---|---|
| `Foundation` | Minimally processed foods, with details about the individual samples | USDA lab analysis | April and October |
| `SR Legacy` | The long-running USDA Standard Reference database | Analyses, calculations and published literature | Final release, April 2018 |
| `Survey (FNDDS)` | Foods and drinks reported in What We Eat in America, the diet part of the NHANES survey | Compiled by USDA from other FoodData Central data | Every two years |
| `Branded` | Packaged foods from national and international brands | Food labels, supplied by manufacturers | Monthly |
| `Experimental` | Foods studied under unusual conditions, such as experimental crop varieties. For research, not diet planning | Peer-reviewed journals | April and October, as data are available |

For everyday ingredients, start with `Foundation` and `SR Legacy`. For a barcode, use `searchByGtinUpc()`, which searches `Branded` only.

Source: USDA's [Data Type Documentation](https://fdc.nal.usda.gov/data-documentation) and [FAQ](https://fdc.nal.usda.gov/faq).
