<template>
    <!-- Mirrors the client drawer: header, move buttons, tabs, checklist. -->
    <div class="flex flex-1 flex-col" aria-hidden="true">
        <div class="space-y-3 border-b border-gray-200 px-6 py-5">
            <div class="skeleton h-3 w-40" />
            <div class="skeleton h-6 w-56" />
            <div class="skeleton h-3.5 w-72 max-w-full" />
            <div class="flex gap-2 pt-1"><div class="skeleton h-8 w-40 rounded-md" /><div class="skeleton h-8 w-44 rounded-md" /></div>
        </div>
        <div class="flex gap-6 border-b border-gray-200 px-6 py-3.5"><div class="skeleton h-4 w-20" /><div class="skeleton h-4 w-16" /><div class="skeleton h-4 w-14" /></div>
        <div class="space-y-3 px-6 py-5">
            <div v-for="n in 4" :key="n" class="space-y-3 rounded-lg border border-gray-200 p-4">
                <div class="flex justify-between"><div class="skeleton h-4 w-48" /><div class="skeleton h-5 w-20 rounded-full" /></div>
                <div class="skeleton h-3 w-64 max-w-full" />
                <div v-if="n < 4" class="skeleton h-12 w-full rounded-md" />
                <div class="flex gap-2"><div class="skeleton h-6 w-16 rounded-md" /><div class="skeleton h-6 w-14 rounded-md" /></div>
            </div>
        </div>
    </div>
</template>
