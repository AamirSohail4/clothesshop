<x-erp.layout :title="bilingual_en('sales.quotations')">
    <x-erp.page-header title-key="sales.quotations" subtitle-key="sales.quotations_subtitle" />

    <x-erp.coming-soon
        :title="$title"
        :description="$description"
        :features="$features"
        icon="bi-file-earmark-text"
    />
</x-erp.layout>
