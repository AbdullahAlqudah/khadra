# Expert Directory Governance

## Source of Truth

ExpertEligibilityService is the authoritative eligibility policy.

ExpertProfile must delegate operational, publication and
consultation eligibility decisions to that service.

## Public Directory Requirements

An expert must have:

- An active user account.
- A verified email address.
- An active expert profile.
- Verified expert status.
- Explicit public publication consent.
- An active primary specialization.
- A valid verified professional qualification.
- An approved, non-expired qualification verification request.

## Consultation Modes

Online and field consultation availability require both
publication eligibility and the corresponding enabled mode.

Availability does not represent a confirmed booking slot.

## Privacy

Public endpoints must use explicit field allowlists.

Private contact information, verification documents, internal
identifiers and security records must not be exposed.

## Matching

Specialization matching must use explicit specialization codes.

Plant compatibility scores must not be represented as expert
ratings or professional quality scores.

No fabricated reviews, ratings or availability.

## Implementation Status

- Centralized model eligibility: implemented.
- Frontend filter normalization: implemented.
- Eligibility contract tests: implemented.
- Public directory API: pending.
- Public expert directory interface: pending.
- Consultation booking integration: pending.

## Architecture

Reuse existing expert profiles, professional qualifications,
specializations and agricultural service infrastructure.

No duplicate expert tables or independent approval workflows.