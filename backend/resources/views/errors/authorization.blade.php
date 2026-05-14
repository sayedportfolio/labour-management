<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied - Labour Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="mx-auto h-24 w-24 bg-red-100 rounded-full flex items-center justify-center">
            <i class="fas fa-lock text-red-600 text-3xl"></i>
        </div>

        <!-- Error Message -->
        <div>
            <h1 class="text-2xl font-bold text-gray-900 mb-4">Authorization Required</h1>
            <p class="text-gray-600 mb-8">
                {{ $message ?? 'You do not have permission to perform this action.' }}
            </p>

            @if(isset($ability) && $ability)
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-8">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800 mb-2">Required Permission:</h3>
                        <p class="text-sm text-blue-700">
                            <code class="bg-blue-100 px-2 py-1 rounded">{{ $ability }}</code>
                        </p>
                        @if(isset($model) && $model)
                        <p class="text-sm text-blue-700 mt-2">
                            Resource: <code class="bg-blue-100 px-2 py-1 rounded">{{ get_class($model) }}</code>
                        </p>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Actions -->
        <div class="space-y-4">
            @if(!auth()->check())
            <a href="{{ route('login') }}"
                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-sign-in-alt mr-2"></i>Login to Continue
            </a>
            @else
            <a href="{{ url('/') }}"
                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-home mr-2"></i>Go to Homepage
            </a>
            @endif

            <button onclick="window.history.back()"
                class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-arrow-left mr-2"></i>Go Back
            </button>
        </div>
    </div>
</body>

</html>