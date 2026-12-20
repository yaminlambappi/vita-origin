# New Client Guide (draft)

1. Copy from LamLab core template (not a prior client's formulas).  
2. Create branch `client/<slug>/main-work`.  
3. Swap brand tokens/assets under `client/<slug>/`.  
4. Reset `config` feature flags; generate new `APP_KEY`.  
5. New database name, cache prefix, storage namespace.  
6. Clear seeds; load only DEMO fixtures for the new client.  
7. Run residue search for previous client names + `lamlab`.  
8. Record assumptions in that client's ledger/register.

Automation: `scripts/new-client.sh` (checklist stub — expand in Phase 0/1).
