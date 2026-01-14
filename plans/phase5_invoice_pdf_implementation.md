# Phase 5: Invoice PDF Generation Implementation Plan

## Overview
Implement a production-grade Chromium-only PDF generation system that works across three hosting environments: local development, shared hosting (PDF disabled), and VPS (queued generation).

## System Architecture

```mermaid
graph TB
    A[InvoiceShow UI] --> B{Invoice Status}
    B -->|Draft| C[Hide PDF Actions]
    B -->|Issued/Paid/Void| D{PDF Exists?}
    D -->|Yes| E[Show Download PDF]
    D -->|No| F{PDF Enabled?}
    F -->|Yes| G[Show Generate PDF]
    F -->|No| H[Show Upgrade Message]
    
    G --> I[InvoicePdfService]
    I --> J{Environment Mode}
    J -->|Local| K[Synchronous Generation]
    J -->|VPS| L[GenerateInvoicePdfJob]
    J -->|Shared| M[Throw Disabled Exception]
    
    K --> N[Browsershot PDF]
    L --> N
    N --> O[Store Artifact]
    O --> P[InvoiceDocument Record]
    P --> Q[Activity Log]
    
    E --> R[InvoicePdfController]
    R --> S[Download PDF]
```

## Implementation Steps

### 1. Configuration Setup
- Create `config/invoice_pdf.php` with environment-based settings
- Configure three operational modes: local, shared, vps
- Set up storage disk for PDF artifacts

### 2. Database Schema
- Create `invoice_documents` table for versioned PDF storage
- Add unique constraint on (invoice_id, type, version)
- Store metadata: SHA256, disk path, generation timestamp

### 3. Core Models
- **InvoiceDocument Model**: Manage PDF artifacts and versions
- **Invoice Model Extensions**: Add PDF helper methods (`latestPdf()`, `nextPdfVersion()`)

### 4. PDF Rendering Layer
- **InvoicePdfViewModel**: Format data for PDF display (money, dates, addresses)
- **PDF Blade Template**: Professional invoice layout with company branding
- **InvoiceRenderController**: HTML-only endpoint for preview

### 5. PDF Generation Service
- **InvoicePdfService**: Core generation logic with validation
- **Browsershot Integration**: Chromium-based PDF generation
- **Artifact Storage**: Versioned file storage with checksums

### 6. Queue Processing (VPS Mode)
- **GenerateInvoicePdfJob**: Queueable job for background processing
- **Idempotent Design**: Safe retries and version management

### 7. Web Endpoints
- **InvoicePdfController**: Download and regeneration endpoints
- **Authorization**: Ensure proper access controls

### 8. UI Integration
- **InvoiceShow Component**: Dynamic PDF action buttons
- **Status-based Logic**: Show/hide actions based on invoice state
- **User Feedback**: Clear messaging for disabled PDF generation

### 9. Testing Strategy
- **Unit Tests**: Mock Browsershot to avoid Chromium dependency
- **Feature Tests**: End-to-end PDF generation workflow
- **Environment Tests**: Verify behavior across all three modes

## File Structure
```
config/
  invoice_pdf.php

database/migrations/
  2026_01_14_XXXXXX_create_invoice_documents_table.php

app/Domain/Billing/
  Models/InvoiceDocument.php
  ViewModels/InvoicePdfViewModel.php
  Services/InvoicePdfService.php

app/Http/Controllers/Web/
  InvoiceRenderController.php
  InvoicePdfController.php

app/Jobs/
  GenerateInvoicePdfJob.php

resources/views/invoices/pdf/
  default.blade.php

app/Livewire/Invoices/
  InvoiceShow.php (updated)

tests/Feature/Billing/
  InvoicePdfGenerationTest.php
```

## Environment Configuration Examples

### Local Development
```env
INVOICE_PDF_ENABLED=true
INVOICE_PDF_MODE=local
INVOICE_PDF_DISK=private
INVOICE_PDF_QUEUE=sync
```

### Shared Hosting
```env
INVOICE_PDF_ENABLED=false
INVOICE_PDF_MODE=shared
```

### VPS/Managed Server
```env
INVOICE_PDF_ENABLED=true
INVOICE_PDF_MODE=vps
INVOICE_PDF_DISK=private
INVOICE_PDF_QUEUE=default
```

## Key Features

### Versioned Artifacts
- Each PDF generation creates a new version
- Historical PDFs remain immutable
- Clear audit trail of document changes

### Environment Adaptability
- **Local**: Immediate generation for development
- **Shared Hosting**: Graceful degradation with clear messaging
- **VPS**: Queued processing for production scalability

### Security & Authorization
- PDF access requires invoice view permission
- Draft invoices cannot generate PDFs
- Proper file storage with access controls

### Error Handling
- Clear exceptions for disabled PDF generation
- Validation for draft invoice attempts
- Graceful failure modes for missing Chromium

## Success Criteria
- ✅ HTML invoice preview works in all environments
- ✅ PDF generation functions locally and on VPS
- ✅ Shared hosting shows clear upgrade messaging
- ✅ PDFs are versioned and immutable
- ✅ UI clearly communicates PDF availability
- ✅ Test suite passes without Chromium dependency

## Next Steps
1. Review and approve this implementation plan
2. Begin implementation in Code mode
3. Test across all three environment configurations
4. Deploy with appropriate environment settings