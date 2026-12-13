<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ name: string; profileUrl: string; homeUrl: string }>();
const breadcrumbs = [{ title: 'Dashboard', href: '/dashboard' }];
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <section class="grid gap-4 p-4 sm:p-6">
            <div>
                <h1 class="text-xl font-semibold">Dashboard</h1>
                <p class="text-sm text-muted-foreground">Welcome, {{ name }}.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <Link :href="profileUrl" class="rounded-xl border p-4 hover:bg-accent">
                    <h2 class="font-medium">Account settings</h2>
                    <p class="text-sm text-muted-foreground">Manage your profile, password, and appearance.</p>
                </Link>
                <a :href="homeUrl" class="rounded-xl border p-4 hover:bg-accent">
                    <h2 class="font-medium">Visit XKAR</h2>
                    <p class="text-sm text-muted-foreground">Browse services, projects, and stories.</p>
                </a>
            </div>
        </section>
    </AppLayout>
</template>
