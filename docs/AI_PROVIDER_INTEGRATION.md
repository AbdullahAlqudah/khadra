# Khadra AI Provider Integration

## Implemented

- Optional OpenAI provider.
- Disabled-by-default configuration.
- Server-side credentials.
- Bounded conversation history.
- Conversation concurrency lock.
- Atomic message persistence.
- Published agricultural knowledge retrieval.
- Verified scientific source filtering.
- Provider response validation.
- Image provider transport.
- Mocked provider tests.

## Operational requirements

- Configure credentials locally, never in Git.
- Select a supported model.
- Use a shared atomic-lock cache in production.
- Obtain appropriate consent before external AI processing.
- Apply per-user usage limits and cost controls before public activation.

## Remaining work

- Connect image transport to the diagnosis lifecycle.
- Diagnosis consent and result presentation.
- Scientific reference presentation.
- Subscription entitlement enforcement.
- Live provider verification.
- Browser acceptance testing.

AI outputs are advisory and are not confirmed plant diagnoses.