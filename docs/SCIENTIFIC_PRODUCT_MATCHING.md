# KHADRA Scientific Product Matching

## Business Objective

Connect published agricultural knowledge to verified commercial
plant identities without allowing commercial incentives to alter
scientific recommendations.

## Existing Data Model

- plant_species
- plant_varieties
- product_plant_links
- products
- product_categories
- product_variants
- units

No duplicate relationship table is introduced.

## Eligibility Rules

A botanical product relationship is eligible when:

1. The product is published.
2. The product category is active.
3. At least one active variant has an active unit.
4. The plant relationship is verified.
5. Verification metadata exists.
6. The species is active and published.
7. An assigned variety belongs to the linked species.

## API

GET /api/v1/catalog/products

Optional filters:

- species: published species slug
- variety: variety public ULID
- category
- search
- page

Species and variety filters are combined using AND.

GET /api/v1/catalog/products/{slug}

Returns plant_identity when a verified relationship exists.
Otherwise plant_identity is null.

## Customer Experience

The encyclopedia and agricultural journey can direct customers
to scientifically linked products.

Search, category selection and pagination preserve plant filters.
Customers can explicitly clear scientific filters.

## Scientific Limitations

Botanical identity is not a guarantee of:

- Environmental suitability
- Current seller stock
- Product effectiveness
- Fertilizer dosage
- Pesticide safety
- Expert specialization

No suitability claim is generated from product names alone.

## Remaining Work

- Database-backed integration tests for all matching rules.
- Verified expert matching by specialization.
- Service suitability relationships.
- Growth-stage compatibility.
- Fertilizer and soil amendment compatibility.
- Seller offer and stock availability integration.
- Browser acceptance testing.