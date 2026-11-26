<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-white tracking-tight flex items-center gap-2">
            <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Quality Assurance — Quality Control Vault
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-document-vault 
                :documents="$documents" 
                :aircrafts="$aircrafts" 
                :category="$category" 
                :categoryKey="$categoryKey" 
                :pageTitle="$pageTitle" 
            />
        </div>
    </div>
</x-app-layout>
