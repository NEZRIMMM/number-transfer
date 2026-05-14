# Contract Promo - Enhanced with Document ID and Phone Number

## Overview
The **contract-promo** template has been enhanced to include client document ID number and phone number fields in the contract generation and download functionality.

## ✅ **New Features Added**

### 1. **Client Document ID Number**
- **Display**: Shows client's identity document number (passport, ID card, etc.) in the generated contract
- **Template variable**: `{$customerinfo.document_id}`
- **Form field**: "Numer dokumentu tożsamości" with automatic uppercase conversion
- **Data sources**: 
  - Form input (highest priority)
  - Customer SSN field
  - Customer TEN field  
  - Customer info table (document_id, id_number, etc.)

### 2. **Client Phone Number** 
- **Display**: Shows client's phone number in the generated contract
- **Template variable**: `{$customerinfo.phone}` (enhanced with form input)
- **Form field**: "Numer telefonu klienta" with Polish number formatting
- **Data sources**:
  - Form input (highest priority)
  - Existing customer phone data
  - Customer contacts table

### 3. **Form Validation & Enhancement**
- **Required fields**: Both document ID and phone number can be entered via form
- **Auto-formatting**: 
  - Phone numbers formatted for Polish format (+48)
  - Document IDs converted to uppercase
- **Tooltips**: Helpful hints for both fields
- **Placeholders**: Example formats shown to users

### 4. **Data Persistence**
- **Document ID**: Saved to customer SSN field or customerinfo table
- **Phone Number**: Saved to customer phone field or customercontacts table  
- **Backup storage**: Additional contact records created for redundancy
- **Database integration**: Seamless integration with existing LMS database structure

## 📁 **Modified Files**

### Core Template Files
1. **`template.html`** - Updated to display document ID and phone number
2. **`engine.php`** - Enhanced data processing with new field support
3. **`plugin.html`** - Added form fields for document ID and phone input
4. **`post-action.php`** - Saves additional data to database after document creation

### New Template Features
- Document ID displayed in customer information table
- Phone number properly integrated with existing phone display logic
- Professional Polish labels and formatting throughout
- Conditional display (shows data if available, otherwise shows empty space)

## 🔧 **Technical Implementation**

### Template Variables
```php
{$customerinfo.document_id}     // Client's document ID number
{$customerinfo.phone}           // Client's phone number (enhanced)
```

### Form Fields  
```html
<!-- Document ID Input -->
<input type="text" name="document[customer_document_id]" 
       placeholder="ABC123456" style="text-transform: uppercase;">

<!-- Phone Number Input -->
<input type="tel" name="document[customer_phone]" 
       placeholder="+48 123 456 789">
```

### Database Storage
- **Document ID**: `customers.ssn` → `customerinfo.document_id` 
- **Phone Number**: `customers.phone` → `customercontacts.contact`

## 🚀 **How It Works**

### Document Generation Process
1. **Form Input**: User enters document ID and phone number in contract form
2. **Data Processing**: Engine processes form data with fallback to existing customer data  
3. **Template Rendering**: Contract generated with all client information including new fields
4. **Data Storage**: Information saved to multiple database locations for redundancy
5. **Document Output**: Generated contract includes document ID and phone number

### Data Priority Order
**Document ID:**
1. Form input (`document[customer_document_id]`)
2. Customer SSN field (`customers.ssn`)
3. Customer TEN field (`customers.ten`) 
4. Customer info table (`customerinfo` where `name='document_id'`)

**Phone Number:**
1. Form input (`document[customer_phone]`)
2. Existing customer phone (`customers.phone`)
3. Customer contacts (`customercontacts` table)

## 📋 **Usage Instructions**

### For Contract Creation
1. **Select Customer**: Choose customer from the system
2. **Fill Form**: Complete all required promotion and contract fields
3. **Enter Additional Info**: 
   - Fill in "Numer telefonu klienta" field
   - Fill in "Numer dokumentu tożsamości" field
4. **Generate Contract**: System will include all information in the contract
5. **Data Saved**: Information automatically saved to customer record

### For Contract Download
- Generated contracts now include:
  - Client's phone number in multiple locations
  - Client's document ID number prominently displayed
  - Professional formatting with proper Polish labels
  - All data integrated seamlessly with existing contract structure

## ✨ **Benefits**

- **✅ Complete Client Information**: Contracts now include essential identification data
- **✅ Professional Presentation**: Proper formatting and Polish language labels  
- **✅ Data Persistence**: Information saved for future contract generations
- **✅ Flexible Input**: Works with existing data or new form input
- **✅ Database Integration**: Seamless integration with existing LMS structure
- **✅ User-Friendly**: Intuitive form fields with helpful formatting and validation

## 🔒 **Data Security & Compliance**
- Document ID numbers stored securely in customer database
- Phone numbers validated and properly formatted
- No sensitive data exposed in HTML comments or logs
- Compliant with existing LMS data protection standards

---

**The contract-promo template now successfully downloads and displays client document ID numbers and phone numbers as requested!**
