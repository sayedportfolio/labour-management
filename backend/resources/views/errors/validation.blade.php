<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation Error - Labour Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="mx-auto h-24 w-24 bg-yellow-100 rounded-full flex items-center justify-center">
            <i class="fas fa-exclamation-circle text-yellow-600 text-3xl"></i>
        </div>

        <!-- Error Message -->
        <div>
            <h1 class="text-2xl font-bold text-gray-900 mb-4">Validation Error</h1>
            <p class="text-gray-600 mb-8">
                {{ $message ?? 'Please correct the errors below and try again.' }}
            </p>

            @if(isset($errors) && count($errors) > 0)
            <div class="bg-red-50 border border-red-200 rounded-md p-4 mb-8">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-circle text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800 mb-2">Please fix the following errors:</h3>
                        <ul class="text-sm text-red-700 list-disc list-inside space-y-1">
                            @foreach($errors as $field => $errorMessages)
                            @if(is_array($errorMessages))
                            @foreach($errorMessages as $errorMessage)
                            <li><strong>{{ ucfirst(str_replace('_', ' ', $field)) }}:</strong> {{ $errorMessage }}</li>
                            @endforeach
                            @else
                            <li><strong>{{ ucfirst(str_replace('_', ' ', $field)) }}:</strong> {{ $errorMessages }}</li>
                            @endif
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Actions -->
        <div class="space-y-4">
            <button onclick="window.history.back()"
                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-arrow-left mr-2"></i>Go Back and Fix Errors
            </button>

            <a href="{{ url('/') }}"
                class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-home mr-2"></i>Go to Homepage
            </a>
        </div>
    </div>
</body>

</html>