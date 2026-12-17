# Karigar — Local Services Platform

**Karigar** is a local services marketplace connecting **Customers**, **Service Providers**, and **Administrators** around structured job requests, competitive quotations, booking management, messaging, reviews, and moderation.

## Architecture Baseline

This repository currently contains the initial system design and architecture diagrams:

- [`Karigar_Use_Case_Diagram.drawio`](./Karigar_Use_Case_Diagram.drawio) — Actor interactions for Customer, Service Provider, and Administrator roles.
- [`Karigar_DFD_Level_0_and_1.drawio`](./Karigar_DFD_Level_0_and_1.drawio) — Context diagram (Level 0) and main processes (`1.0`–`7.0`) with data stores (`D1`–`D6`) (Level 1).
- [`Karigar_ER_Diagram.drawio`](./Karigar_ER_Diagram.drawio) — Relational data model covering 13 core entities (`USERS`, `PROVIDER_PROFILES`, `PROVIDER_SERVICES`, `CATEGORIES`, `SERVICES`, `JOB_REQUESTS`, `QUOTATIONS`, `BOOKINGS`, `JOB_PHOTOS`, `NOTIFICATIONS`, `MESSAGES`, `REVIEWS`, `COMPLAINTS`).
- [`Karigar_Activity_Diagram.drawio`](./Karigar_Activity_Diagram.drawio) — End-to-end job request, quotation selection, booking acceptance/completion, and review lifecycle.

## Status

Initial architecture baseline committed. Application scaffolding and implementation will follow.
