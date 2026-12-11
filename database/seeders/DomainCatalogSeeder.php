<?php

namespace Database\Seeders;

use App\Models\CounsellingCategory;
use App\Models\DisciplinaryCategory;
use App\Models\EventCategory;
use App\Models\FeedbackCategory;
use App\Models\OrganisationCategory;
use App\Models\ScholarshipCategory;
use App\Models\WelfareCategory;
use Illuminate\Database\Seeder;

class DomainCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $organisationCategories = [
            'academic' => 'Academic',
            'religious' => 'Religious',
            'cultural' => 'Cultural',
            'social' => 'Social',
            'sports' => 'Sports',
            'professional' => 'Professional',
            'other' => 'Other',
        ];

        foreach ($organisationCategories as $name => $label) {
            OrganisationCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }

        $eventCategories = [
            'academic_seminar' => 'Academic seminar',
            'workshop' => 'Workshop',
            'religious' => 'Religious',
            'cultural' => 'Cultural',
            'sports' => 'Sports',
            'social' => 'Social',
            'fundraising' => 'Fundraising',
            'orientation' => 'Orientation',
            'conference' => 'Conference',
            'organisation_event' => 'Organisation event',
            'other' => 'Other',
        ];

        foreach ($eventCategories as $name => $label) {
            EventCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }

        $disciplinaryCategories = [
            'cultism' => 'Cultism',
            'harassment' => 'Harassment',
            'fighting' => 'Fighting',
            'theft' => 'Theft',
            'examination_misconduct' => 'Examination misconduct',
            'threats' => 'Threats',
            'bullying' => 'Bullying',
            'property_damage' => 'Property damage',
            'substance_related' => 'Substance-related misconduct',
            'other' => 'Other',
        ];

        foreach ($disciplinaryCategories as $name => $label) {
            DisciplinaryCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }

        $scholarshipCategories = [
            'merit' => 'Merit scholarship',
            'need_based' => 'Need-based scholarship',
            'government' => 'Government scholarship',
            'private' => 'Private scholarship',
            'corporate' => 'Corporate sponsorship',
            'university_bursary' => 'University bursary',
            'emergency_assistance' => 'Emergency assistance',
            'other' => 'Other',
        ];

        foreach ($scholarshipCategories as $name => $label) {
            ScholarshipCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }

        $welfareCategories = [
            'financial_hardship' => 'Financial hardship',
            'accommodation' => 'Accommodation',
            'medical_assistance' => 'Medical assistance',
            'food_insecurity' => 'Food insecurity',
            'emergency_assistance' => 'Emergency assistance',
            'disability_support' => 'Disability support',
            'family_challenges' => 'Family-related challenges',
            'other' => 'Other',
        ];

        foreach ($welfareCategories as $name => $label) {
            WelfareCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }

        $counsellingCategories = [
            'academic' => 'Academic',
            'career' => 'Career',
            'personal' => 'Personal',
            'family' => 'Family',
            'emotional_support' => 'Emotional support',
            'relationship_social' => 'Relationship and social issues',
            'crisis_related' => 'Crisis-related support',
            'other' => 'Other',
        ];

        foreach ($counsellingCategories as $name => $label) {
            CounsellingCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }

        $feedbackCategories = [
            'complaint' => 'Complaint',
            'suggestion' => 'Suggestion',
            'service_quality' => 'Service quality',
            'staff_conduct' => 'Staff conduct',
            'welfare' => 'Welfare',
            'system_issue' => 'System issue',
            'other' => 'Other',
        ];

        foreach ($feedbackCategories as $name => $label) {
            FeedbackCategory::firstOrCreate(
                ['name' => $name],
                ['label' => $label, 'is_active' => true],
            );
        }
    }
}
