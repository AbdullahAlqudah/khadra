# KHADRA Agricultural Recommendation Engine

## Purpose

Provide explainable rule-based recommendations using
existing agricultural knowledge and published plant profiles.

## Supported Environmental Metrics

| Metric | Weight |
|---|---:|
| Temperature | 35 |
| Soil pH | 25 |
| Sunlight hours | 25 |
| Humidity | 15 |

The existing weighting model is preserved.

## Compatibility

Compatibility is the weighted proportion of evaluated
conditions that match the recorded plant profile.

Compatibility is not a probability of cultivation success.

## Data Coverage

Coverage measures evaluated weight relative to the
weight of supplied conditions.

Missing or invalid profile ranges are unknown rather
than compatible or incompatible.

## Input Completeness

Input completeness reports how many of the four
supported environmental conditions were supplied.

A compatibility score of 100 does not imply complete
environmental information.

## Seasonal Rules

Months must be between 1 and 12.

Season boundaries are inclusive.

Cross-year growing seasons are supported.

## Scientific Integrity

- Do not fabricate plant profile values.
- Do not silently convert invalid values to zero.
- Do not treat missing scientific data as a positive match.
- Preserve existing scientific references.
- Keep the existing publication and review workflow.
- Explain incompatible and unknown environmental conditions.

## Security and Architecture

Existing API routes, authentication, authorization,
CSRF protection and recommendation persistence remain
unchanged.

The recommendation engine remains independent from
any external AI provider.

## Remaining Master Requirements

- Location-specific climate data integration.
- Agricultural region and climate zone matching.
- Variety-specific recommendations.
- Hard suitability filters.
- Personalized annual seasonal calendar.
- Soil and water requirement integration.
- Plant-specific marketplace product matching.
- Agricultural service recommendations.
- AI-assisted conversational recommendations.
- Expert review and agricultural knowledge governance.

These capabilities require separate acceptance testing.