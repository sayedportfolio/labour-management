<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Error - Labour Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-50 min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 text-center">
        <!-- Error Icon -->
        <div class="mx-auto h-24 w-24 bg-red-100 rounded-full flex items-center justify-center">
            <i class="fas fa-exclamation-triangle text-red-600 text-3xl"></i>
        </div>

        <!-- Error Message -->
        <div>
            <h1 class="text-4xl font-bold text-gray-900 mb-4">500</h1>
            <h2 class="text-xl font-semibold text-gray-700 mb-4">Server Error</h2>
            <p class="text-gray-600 mb-8">
                We're sorry, but something went wrong on our end. Our team has been notified and is working to fix the issue.
            </p>
        </div>

        <!-- Actions -->
        <div class="space-y-4">
            <a href="{{ url('/') }}"
                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-home mr-2"></i>Go to Homepage
            </a>

            <button onclick="window.history.back()"
                class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                <i class="fas fa-arrow-left mr-2"></i>Go Back
            </button>
        </div>

        <!-- Technical Details (only in debug mode) -->
        @if(config('app.debug'))
        <div class="mt-8 p-4 bg-gray-100 rounded-lg text-left">
            <h3 class="text-sm font-medium text-gray-900 mb-2">Technical Details:</h3>
            <div class="text-xs text-gray-600 font-mono">
                @if(isset($exception))
                <div><strong>Exception:</strong> {{ get_class($exception) }}</div>
                <div><strong>Message:</strong> {{ $exception->getMessage() }}</div>
                <div><strong>File:</strong> {{ $exception->getFile() }}:{{ $exception->getLine() }}</div>
                @endif
            </div>
        </div>
        @endif
    </div>
</body>

</html>