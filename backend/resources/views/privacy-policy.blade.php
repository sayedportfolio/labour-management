<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy Policy - LabourLink</title>
    <link href="https://cdn.tailwindcss.com" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Navigation -->
        <nav class="bg-white shadow-lg">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <h1 class="text-xl font-bold text-gray-900">LabourLink</h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="{{ route('login') }}" class="text-indigo-600 hover:text-indigo-700">Sign In</a>
                        <a href="/" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">Home</a>
                    </div>
                </div>
            </div>
        </nav>

        <div class="max-w-4xl mx-auto py-8 px-4">
            <h1 class="text-3xl font-bold text-gray-900 mb-8">Privacy Policy</h1>

            <div class="bg-white rounded-lg shadow p-8 space-y-6">
                <section>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">Information We Collect</h2>
                    <p class="text-gray-600 leading-relaxed">
                        We collect information you provide directly to us, such as when you create an account,
                        use our services, or contact us for support.
                    </p>
                </section>

                <section>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">How We Use Your Information</h2>
                    <p class="text-gray-600 leading-relaxed">
                        We use the information we collect to provide, maintain, and improve our services,
                        process transactions, and communicate with you.
                    </p>
                </section>

                <section>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">Information Sharing</h2>
                    <p class="text-gray-600 leading-relaxed">
                        We do not sell, trade, or otherwise transfer your personal information to third parties
                        without your consent, except as described in this policy.
                    </p>
                </section>

                <section>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">Data Security</h2>
                    <p class="text-gray-600 leading-relaxed">
                        We implement appropriate security measures to protect your personal information
                        against unauthorized access, alteration, disclosure, or destruction.
                    </p>
                </section>

                <section>
                    <h2 class="text-2xl font-semibold text-gray-900 mb-4">Contact Us</h2>
                    <p class="text-gray-600 leading-relaxed">
                        If you have any questions about this Privacy Policy, please contact us at
                        <a href="mailto:privacy@labourlink.com" class="text-indigo-600 hover:text-indigo-700">privacy@labourlink.com</a>
                    </p>
                </section>
            </div>
        </div>
    </div>
</body>

</html>