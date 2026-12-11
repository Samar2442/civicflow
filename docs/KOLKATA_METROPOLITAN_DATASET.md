# Kolkata Metropolitan Area (KMA) Synthetic Demo Dataset

## Overview
CIVICFLOW includes a synthetic demonstration dataset modeling the **Kolkata Metropolitan Area (KMA)**, West Bengal, India across 6 metropolitan districts:
- **Kolkata**
- **Howrah**
- **North 24 Parganas**
- **South 24 Parganas**
- **Hooghly**
- **Nadia** (KMA portion: Kalyani, Gayespur)

## Urban Local Bodies (50 Total Entries)
- **42 Officially Verified KMA Local Bodies** (`verification_status = official_verified`, `dataset_type = kma_demo`):
  - **4 Municipal Corporations**: Kolkata Municipal Corporation, Howrah Municipal Corporation, Bidhannagar Municipal Corporation, Chandernagore Municipal Corporation.
  - **1 Notified Area Authority**: Nabadiganta Industrial Township Authority (NDITA).
  - **37 Municipalities**: Bally, Uluberia, Baranagar, Kamarhati, Panihati, Khardah, Titagarh, Barrackpore, North Barrackpore, Garulia, Bhatpara, Naihati, Halisahar, Kanchrapara, Dum Dum, North Dum Dum, South Dum Dum, Madhyamgram, Barasat, New Barrackpore, Rajpur Sonarpur, Baruipur, Budge Budge, Pujali, Maheshtala, Uttarpara Kotrung, Konnagar, Rishra, Serampore, Baidyabati, Champdany, Bhadreswar, Hooghly-Chinsurah, Bansberia, Dankuni, Kalyani, Gayespur.
- **8 Explicitly Labeled Synthetic Demo Placeholders** (`verification_status = synthetic_demo`, `dataset_type = synthetic_placeholder`):
  - `SYN-KMA-01` through `SYN-KMA-08` (clearly marked as synthetic placeholders to reach the 50-ULB demo target without inventing official municipality names).

## Operational & User Records Seeded
- **Users**: 250 Citizens (`kma.citizen.001@example.test` .. `250`), 50 Field Officers, 25 Contractors, 10 Department Heads, 5 Municipal Admins.
- **Operational Records (1,500+ target met)**:
  - 350 Infrastructure Assets (`AST-KMA-0001` .. `0350`)
  - 450 Citizen Incidents (`CVF-KMA-000001` .. `000450`)
  - 180 Inspections (`INSP-KMA-000001` .. `000180`)
  - 150 Work Orders (`WO-KMA-000001` .. `000150`)
  - 100 Asset Maintenance Histories
  - 100 Incident Evidence Metadata Records
  - 80 Risk Assessment Records
  - 20 Emergency Alerts (`ALT-KMA-001` .. `020`)
  - 40 Community Verification Records
  - 30 SLA Tracking Records
  - 50 Municipal Budgets + 60 Reconciled Expenditures (`EXP-KMA-00001` .. `00060`)
