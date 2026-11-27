<?php

return [
    'onboarding' => [
        // Common & Shell Layout
        'common' => [
            'back_to_hub' => 'Back to Command Hub',
            'save_and_continue' => 'Save & Continue',
            'save_and_hub' => 'Save & Return to Hub',
            'previous_step' => 'Previous Step',
            'step_1_title' => 'Business Identity',
            'step_2_title' => 'Storefront & Location',
            'step_3_title' => 'Verification Documents',
            'step_nav_hint' => 'You can freely navigate between completed steps to review or edit your details before verification.',
            'abdel_aziz_street' => 'Abdel Aziz Street · Downtown Cairo',
            'district_tag' => 'Abdel Aziz Street · Downtown Cairo',
            'district_badge' => 'Certified Commercial Zone',
        ],
        'portal_title' => 'Shaabyati for Merchants',
        'portal_badge' => 'Partner Activation Hub',
        'meta_title' => 'Merchant Store Setup & Launch — Shaabyati',
        'district_tag' => 'Abdel Aziz Street · Downtown Cairo',
        'district_badge' => 'Certified Commercial Zone',
        'marketplace_link' => 'Stores Directory',
        'logout' => 'Sign Out',
        'back_to_hub' => 'Back to Command Hub',
        'abdel_aziz_street' => 'Abdel Aziz Street · Downtown Cairo',
        'footer_notice' => 'Shaabyati Platform for Specialized Commercial Streets and Markets in Egypt',
        'footer_pilot' => 'Pilot Commercial District: Abdel Aziz Street, Attaba, Downtown Cairo',
        'tax_number' => 'Tax Registration No. 742-881-209',
        'errors_heading' => 'Please review and correct the following errors:',

        // Dashboard (Command Hub)
        'hub' => [
            'meta_title' => 'Store Activation Command Hub',
            'banner_title' => 'Storefront & Commercial Entity Launch Center',
            'banner_desc' => 'Complete the three guided field milestones to publish your store in Abdel Aziz Street, verify your Commercial Register, and activate online customer orders.',

            // Milestones
            'm1_label' => 'Business Entity & Store Registration',
            'm1_desc' => 'Define commercial identity, trade model, and initial physical store record.',
            'm1_completed' => 'Completed',
            'm1_in_progress' => 'In Progress',
            'm1_cta' => 'Continue Store Setup',
            'm1_cta_edit' => 'Edit Business Profile',

            'm2_label' => 'Storefront Publication & Map Pinning',
            'm2_desc' => 'Pin precise shop entrance coordinates on the street map, upload storefront signage and display shelves.',
            'm2_published' => 'Published in Directory',
            'm2_pending' => 'Pending Location & Photos',
            'm2_blockers_title' => 'Requirements to publish your store to shoppers:',
            'm2_blocker_profile' => 'Complete physical store location and detailed street address.',
            'm2_cta_location' => 'Set Store Location',
            'm2_cta_edit' => 'Edit Storefront & Location',
            'm2_cta_verification' => 'Proceed to Verification',

            'm3_label' => 'Online Selling Activation & KYC Vault',
            'm3_desc' => 'Submit Commercial Register and National ID documents to activate digital payments and checkout.',
            'm3_completed' => 'Selling & Payments Active',
            'm3_under_review' => 'Under Legal Review',
            'm3_not_submitted' => 'Documents Required',
            'm3_cta' => 'Upload KYC & CR Documents',
            'm3_cta_manage' => 'Upload & Manage Documents',

            // Steps
            'step_phone_verified' => 'Phone Verification',
            'step_business_created' => 'Business Entity Created',
            'step_store_created' => 'Market Storefront Created',
            'step_store_profile_complete' => 'Store Profile & Location Complete',
            'step_store_published' => 'Published to Shoppers',
            'step_verification_submitted' => 'Documents Submitted',
            'step_verification_approved' => 'Merchant Verification Approved',
            'step_payment_activated' => 'Payment Gateway Connected',
            'step_selling_eligible' => 'Ready for Online Orders',

            // Next Actions
            'action_create_store' => 'Create Your First Store',
            'action_complete_store_profile' => 'Complete Store Profile & Location',
            'action_submit_verification' => 'Submit Commercial Register for Verification',
            'action_await_verification' => 'Documents Under Review & Auditing',
            'action_resubmit_verification' => 'Fix & Resubmit Verification Documents',
            'action_contact_support' => 'Verification Declined — Contact Support',
            'action_view_dashboard' => 'Merchant Management Hub',
            'm3_needs_changes' => 'Action Required (Changes Requested)',
            'm3_rejected' => 'Verification Declined',
            'm3_cta_resubmit' => 'Fix & Resubmit Documents',
            'm3_cta_support' => 'Contact Support',
            'm3_reviewer_feedback' => 'Reviewer Feedback & Required Changes:',
            'm3_blocker_needs_changes' => 'Compliance team requested document corrections. Review feedback and re-upload.',
            'm3_blocker_rejected' => 'Verification was declined. Contact support or your field activation officer.',

            // Field Officer Bar
            'officer_label' => 'Abdel Aziz Street Activation Officer:',
            'officer_name' => 'Capt. Ahmed Fawzy',
            'officer_desc' => 'Available for free on-site storefront photography and entrance GPS verification.',

            // Readiness Sidebar
            'readiness_gauge_title' => 'Store Launch Readiness Gauge',
            'readiness_done_label' => 'Setup Completed',
            'readiness_full' => 'Your store is fully setup and ready for direct sales',
            'readiness_almost' => 'You are close to launching your store to shoppers',
            'readiness_early' => 'Start by completing your storefront details and location',
            'readiness_notice' => 'Your storefront appears in the Abdel Aziz Street directory once location is saved and Commercial Register is submitted.',

            // Live Preview Card
            'preview_title' => 'Live Preview: Customer View',
            'preview_placeholder_title' => 'Abdel Aziz Street Storefront',
            'preview_placeholder_subtitle' => 'Photo will appear once uploaded',
            'preview_verified_seal' => 'Commercial Register Verified',
            'preview_default_address' => '42 Abdel Aziz Street, Downtown Cairo',
            'preview_logistics' => 'Instant shop pickup and nationwide shipping',
            'preview_badge_warranty' => 'Certified Local Warranty',
            'checklist_title' => 'Directory Listing Requirements:',
            'checklist_item_1' => 'Business name and trade model (Retail / Wholesale)',
            'checklist_item_2' => 'Shop entrance pin on street map',
            'checklist_item_3' => 'Commercial Register & Tax Card documents',
        ],

        // Business Form (Milestone 1)
        'business' => [
            'meta_title' => 'Register Business Identity & Entity',
            'stepper_stage' => 'Stage 1 of 3',
            'stepper_title' => 'Commercial Identity & Legal Entity',
            'heading' => 'Register Your Business Information',
            'desc' => 'Enter your commercial shop name and trade model (Retail or Wholesale). This identity represents your business in the Abdel Aziz Street directory and customer mobile apps.',

            // Fields
            'display_name_label' => 'Store / Business Name — Commercial Display Name (Public Customer Name)',
            'display_name_hint' => 'As seen on shop signage',
            'display_name_placeholder' => 'e.g., Al-Basha Electronics & Home Appliances',
            'legal_name_different_checkbox' => 'Legal business name is different from store display name',
            'legal_name_label' => 'Legal Business Name (from Commercial Register)',
            'legal_name_hint' => 'Optional if identical to commercial name',
            'legal_name_placeholder' => 'e.g., Al-Basha Trading & Distribution LLC',
            'business_type_label' => 'Trade Nature & Business Model',

            // Types
            'type_retail' => 'Retail (قطاعي)',
            'type_retail_desc' => 'Direct consumer sales by the piece for walk-in shoppers.',
            'type_wholesale' => 'Wholesale (جملة)',
            'type_wholesale_desc' => 'Bulk supply and commercial invoices for retailers.',
            'type_both' => 'Both (Wholesale & Retail)',
            'type_both_desc' => 'Walk-in showroom visitors plus bulk carton supply.',

            // Category & Description
            'category_label' => 'Primary Merchandise Category',
            'category_placeholder' => 'Select primary store specialization...',
            'description_label' => 'Storefront & Business Bio (Optional)',
            'description_placeholder' => 'Briefly introduce your store history, years on Abdel Aziz Street, and authorized brand dealerships...',

            // Actions
            'submit_btn' => 'Save & Proceed to Storefront Setup',
            'pending_warning_title' => 'Application Under Review',
            'pending_warning_desc' => 'Your onboarding application is currently under review by compliance. Saving changes now will withdraw your submission and require resubmitting.',
            'locked_notice_title' => 'Profile Verified & Locked',
            'locked_notice_desc' => 'Your merchant identity has been verified. To request changes to your legal entity or commercial registration, please contact admin support.',

            // Sidebar
            'preview_title' => 'Live Store Identity Preview',
            'preview_badge_verified' => 'CR Verified',
            'preview_badge_warranty' => 'Certified Warranty',
            'preview_default_name' => 'Commercial Shop Name',
            'preview_default_address' => 'Abdel Aziz Street, Downtown Cairo',
            'protection_title' => 'Brand & Identity Protection',
            'protection_desc' => 'Registering your shop name on Shaabyati protects your commercial trademark across Cairo specialized wholesale districts.',
        ],

        // Store Form (Milestone 2)
        'store' => [
            'meta_title' => 'Register Physical Storefront & Map Pinning',
            'stepper_stage' => 'Stage 2 of 3',
            'stepper_title' => 'Physical Storefront & Map Location',
            'heading' => 'Register Physical Store Location & Details',
            'desc' => 'Select your commercial shopping district, pin your exact entrance on the map to guide shoppers, and upload your exterior storefront photos.',

            // Market
            'market_label' => 'Commercial Market / Specialized District',
            'market_placeholder' => 'Select commercial district for your shop...',
            'market_active_badge' => 'Active District',
            'market_request_link' => 'Market not listed? Request addition',
            'market_pilot_notice' => 'Currently active pilot zone: Abdel Aziz Street (Attaba, Downtown Cairo).',

            // Names & Address
            'name_single_label' => 'Store / Branch Name (Primary Name)',
            'name_single_placeholder' => 'e.g., Al-Basha Store — Downtown Branch',
            'name_ar_label' => 'Storefront Branch Name (Arabic)',
            'name_ar_placeholder' => 'e.g., فرع شارع عبد العزيز الرئيسي',
            'name_en_label' => 'Storefront Branch Name (Latin / English)',
            'name_en_placeholder' => 'e.g., Abdel Aziz Main Branch',
            'address_label' => 'Detailed Physical Street Address & Landmark',
            'address_placeholder' => 'e.g., 42 Abdel Aziz Street, next to Omar Effendi, Downtown Cairo',

            // Map
            'map_title' => 'Pin Shop Entrance on Street Map',
            'map_subtitle' => 'Pan the map or drag the pin to set the exact shop entrance door',
            'map_my_location' => 'My Current Location',
            'map_pin_label' => 'Storefront Entrance',
            'map_fallback_title' => 'Abdel Aziz Street Commercial Map',
            'map_fallback_desc' => 'Default district center coordinates set. You can edit coordinates manually or enable map services.',
            'latitude_label' => 'Latitude',
            'longitude_label' => 'Longitude',
            'plus_code_title' => 'Doorstep Plus Code (Open Location Code)',
            'plus_code_accuracy_badge' => '3m Doorstep Precision',
            'plus_code_desc' => 'Unique digital location code pinpointing your store entrance for shoppers and couriers via Google Maps without complex coordinates.',
            'plus_code_copied' => 'Plus Code copied to clipboard',

            // Contacts
            'contact_phone_unified_label' => 'Store Contact Phone Number',
            'contact_phone_unified_hint' => "We'll use this for customer orders and verification",
            'contact_phone_label' => 'Store Landline / Direct Phone',

            // Photos
            'photos_single_heading' => 'Storefront Signage Photo (Mandatory)',
            'photos_heading' => 'Storefront Signage & Interior Photos',
            'photos_hint' => 'Supports JPG or PNG up to 10MB',
            'photo_storefront_required_badge' => 'Required for Activation',
            'photo_storefront_title' => 'Storefront & Signage',
            'photo_storefront_desc' => 'Clear photo of shop exterior showing the outdoor signboard.',
            'photo_interior_title' => 'Interior & Display Shelves',
            'photo_interior_desc' => 'Photo of display shelves and products inside the showroom.',
            'photo_logo_title' => 'Storefront Logo / Badge',
            'photo_logo_desc' => 'Square icon or brand mark for public store cards.',
            'photos_deferred_notice' => 'Interior shelves and custom store logos can be added later in your store settings after activation.',

            // Submit
            'submit_btn' => 'Save & Proceed to Verification',

            // Sidebar
            'preview_title' => 'Abdel Aziz Storefront Preview',
            'preview_placeholder_title' => 'Abdel Aziz Storefront',
            'preview_badge_pinned' => 'Entrance Pinned on Map',
            'preview_badge_verified' => 'Field Certified',
            'accuracy_title' => 'Why Entrance Accuracy Matters',
            'accuracy_desc' => 'Cairo commercial alleys are dense with foot traffic. Precise GPS entrance pinning guides customers directly to your doorstep using turn-by-turn walking navigation.',

            // Modal
            'modal_title' => 'Request Commercial Market Addition',
            'modal_desc' => 'If your shop is located in an unlisted specialized commercial district (such as El Mosky or Roxy Street), submit details and our field team will verify its boundaries.',
            'modal_market_name' => 'Market / Street Name',
            'modal_market_placeholder' => 'e.g., Souq El-Attaba / Roxy Street',
            'modal_city' => 'City / Governorate',
            'modal_city_placeholder' => 'e.g., Cairo, Heliopolis',
            'modal_notes' => 'Notes or Landmarks (Optional)',
            'modal_cancel' => 'Cancel',
            'modal_submit' => 'Submit Market Request',
            'modal_success' => 'Thank you! Your market request has been recorded. Our team will review and approve it.',
            'modal_error' => 'Unable to submit request. Please try again.',
            'geo_not_supported' => 'Geolocation is not supported by your browser.',
            'geo_failed' => 'Could not retrieve location: ',
            'pending_warning_title' => 'Application Under Review',
            'pending_warning_desc' => 'Your store details are currently under compliance review. Saving changes now will withdraw your submission and require resubmitting.',
            'locked_notice_title' => 'Storefront Verified & Locked',
            'locked_notice_desc' => 'Your storefront and physical location have been verified and activated.',
            'photo_on_record_badge' => 'Photo on record — upload new file to replace',
        ],

        // Verification Form (Milestone 3)
        'verification' => [
            'meta_title' => 'Legal Verification & Commercial Register Vault',
            'stepper_stage' => 'Stage 3 of 3',
            'stepper_title' => 'Official Verification & Commercial Register Vault',
            'heading' => 'Verify Commercial Entity & Activate Selling',
            'desc' => 'Upload required legal documentation to officially certify your store and enable digital payments. All files are securely encrypted and stored in private compliant storage.',

            // Statuses
            'status_label' => 'Legal Verification Status',
            'status_approved' => 'Approved — Commercial identity verified and online selling activated',
            'status_pending' => 'Pending Review — Documents under compliance audit and legal inspection',
            'status_needs_changes' => 'Changes Required — Please re-upload corrected documents as noted below',
            'status_rejected' => 'Rejected — Verification declined, please reach out to support',
            'status_not_submitted' => 'Not Submitted — Required to enable checkout and receive customer orders',

            // Review history
            'review_history_title' => 'Review History & Compliance Feedback',
            'decision_approved' => 'Approved',
            'decision_needs_changes' => 'Changes Requested',

            // Bento KYC Vault
            'doc_national_id_title' => 'National ID Card',
            'doc_national_id_hint' => 'Owner or authorized signatory',
            'doc_national_id_badge' => 'Required',
            'doc_national_id_fasttrack_badge' => 'Fast-Track Immediate Activation',
            'doc_national_id_desc' => 'Clear front and back photo or PDF scan (max 10MB).',
            'doc_national_id_fasttrack_desc' => 'Upload a clear front and back scan of your National ID to activate your store and start listing products immediately.',

            'optional_accordion_title' => 'Unlock Higher Payout Limits & Official Enterprise Badge (Optional)',
            'optional_accordion_subtitle' => 'Commercial Register, Tax Card, and Store Premises Proof',
            'optional_accordion_badge' => 'Optional — Can be added later',
            'optional_accordion_desc' => 'Upload these documents now or later from your dashboard to unlock higher settlement limits and receive the Gold Verified Merchant badge.',

            'doc_cr_title' => 'Active Commercial Register',
            'doc_cr_hint' => 'Recent extract issued within 3 months',
            'doc_cr_badge' => 'Recommended',
            'doc_cr_desc' => 'Recent Commercial Register extract to certify business standing and unlock high transaction limits.',

            'doc_tax_title' => 'Tax Authority Card',
            'doc_tax_hint' => 'Egyptian Tax Authority',
            'doc_tax_badge' => 'Optional',
            'doc_tax_desc' => 'Photo of Tax Card showing commercial tax file and registration numbers.',

            'doc_other_title' => 'Premises Lease or Utility Bill',
            'doc_other_hint' => 'Physical store premises proof',
            'doc_other_badge' => 'Optional',
            'doc_other_desc' => 'Recent electricity bill or commercial lease contract for the shop premises.',

            // Failure & Re-submission Banners
            'needs_changes_banner_title' => 'Action Required: Verification Corrections Requested',
            'needs_changes_banner_desc' => 'The compliance audit team requested corrections on your documents. Please review the feedback below and upload corrected files.',
            'rejected_banner_title' => 'Verification Submission Declined',
            'rejected_banner_desc' => 'Your verification request could not be approved based on the submitted records. Please contact support or your field officer to appeal.',
            'resubmit_btn' => 'Upload Corrected Documents & Resubmit',

            // Previous Uploads
            'uploaded_records_title' => 'Documents on Record',
            'doc_type_prefix' => 'Document Type:',
            'doc_type_national_id' => 'National ID Card',
            'doc_type_cr' => 'Commercial Register',
            'doc_type_tax' => 'Tax Card',
            'doc_type_other' => 'Store Premises Proof',
            'status_doc_approved' => 'Approved',
            'status_doc_pending' => 'Pending Review',
            'status_doc_rejected' => 'Rejected',

            // Submit
            'submit_btn' => 'Upload & Submit for Compliance Review',

            // Sidebar
            'compliance_title' => 'Legal Compliance & Protection',
            'compliance_point_1' => 'Compliant with Egyptian Consumer Protection Law No. 181 and E-Commerce Regulations.',
            'compliance_point_2' => 'Grants your storefront the Gold "Commercial Register Verified" badge in directory search.',
            'compliance_point_3' => 'Enables unlimited payment collection via InstaPay, cards, and bank settlements.',
            'review_sla_title' => 'Review & Approval SLA:',
            'review_sla_desc' => 'Submitted documents are audited by compliance within 24 business hours with instant notification.',
            'support_title' => 'Need Help with Documents?',
            'support_desc' => 'If you need assistance photographing or uploading your Commercial Register or Tax Card, contact your field activation officer directly.',
        ],

        // Controller Flash Messages
        'flash' => [
            'business_saved' => 'Business entity created successfully! Next step: register your physical storefront.',
            'business_updated' => 'Business profile updated successfully! Next step: verify your storefront details.',
            'store_saved' => 'Store registered successfully! Next step: submit Commercial Register for verification.',
            'store_updated' => 'Store details updated successfully! Next step: review or upload verification documents.',
            'no_documents_selected' => 'Please select at least one document to upload.',
            'verification_submitted' => 'Verification documents submitted successfully! Compliance team will review them.',
            'verified_welcome' => 'Your business is fully verified! Welcome to your merchant management panel.',
            'locked_approved' => 'Your information is locked from editing because your commercial account is already verified and active.',
            'pending_withdraw_warning' => 'Saving modifications will withdraw your pending verification submission. You will need to resubmit after editing.',
        ],
    ],
];
