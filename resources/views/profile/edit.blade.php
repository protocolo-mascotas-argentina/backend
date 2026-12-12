@extends('layouts.landing')

@section('title', 'Perfil')

@section('content')

    @include('landing.header')

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div id="profile-information" class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg scroll-mt-20">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div id="username" class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg scroll-mt-20">
                <div class="max-w-xl">
                    @include('profile.partials.update-username-form')
                </div>
            </div>

            <div id="password" class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg scroll-mt-20">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div id="notifications" class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg scroll-mt-20">
                <div class="max-w-xl">
                    @include('profile.partials.update-notification-preferences-form')
                </div>
            </div>

            <div id="delete-account" class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg scroll-mt-20">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>

@endsection
