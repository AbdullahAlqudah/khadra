# Public Agricultural Expert Directory

## Public endpoints

- GET /api/v1/public/experts
- GET /api/v1/public/experts/specializations
- GET /api/v1/public/experts/{publicId}

## Eligibility

- Active user account.
- Verified email.
- Non-deleted user.
- Active expert profile.
- Verified expert profile.
- Explicit public publication.
- Active primary specialization.
- Valid approved professional qualification.
- Active verification type.
- Non-expired qualification and verification request.

The qualification query is shared with ExpertEligibilityService.

## Privacy

Public responses use an explicit field allowlist.

Email, phone, internal user identifiers, certificate numbers,
private documents and verification request identifiers are excluded.

## Search and pagination

Search supports expert names, professional titles and active
specialization names.

Consultation filters support online and field consultations.

Maximum page size: 24.

## Business boundaries

The directory is a discovery feature.

It does not create appointments, assign experts, collect payments,
or promise consultation availability.

Agricultural service requests remain independent until an explicit
expert assignment and consultation workflow is implemented.

## Remaining validation

- Database-backed visibility and privacy integration tests.
- Qualification expiry and revocation integration tests.
- Browser accessibility and bilingual acceptance testing.
- Expert-specific booking and assignment workflow.