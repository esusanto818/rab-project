---
name: dependency-mapping
description: Identify direct and transitive dependencies and change blast radius for RAB-Project modules and shared assets.
---
# Dependency Mapping

For each requested change, map upstream callers and downstream consumers across PHP includes, JS imports/calls, routes, JSON contracts, CSS selectors, shared helpers, DB objects, and business workflows. Classify edges as VERIFIED_DIRECT, VERIFIED_RUNTIME, INFERRED, or UNKNOWN. Identify sibling modules that share the same selector/helper/endpoint/table. Do not treat a name match as proof of dependency. Produce a small impact matrix and regression targets. Never alter FK/nullability or create stubs to hide missing dependencies.
