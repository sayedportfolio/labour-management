<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Register - Labour Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        function toggleUserType(type) {
            const labourFields = document.getElementById('labour-fields');
            const companyFields = document.getElementById('company-fields');
            const userTypeInput = document.querySelector('input[name="user_type"]');

            if (type === 'labour') {
                labourFields.classList.remove('hidden');
                companyFields.classList.add('hidden');
                userTypeInput.value = 'labour';
            } else {
                labourFields.classList.add('hidden');
                companyFields.classList.remove('hidden');
                userTypeInput.value = 'company';
            }

            // Update button styles
            const labourBtn = document.querySelector('button[onclick*="labour"]');
            const companyBtn = document.querySelector('button[onclick*="company"]');

            if (type === 'labour') {
                labourBtn.className = 'px-4 py-2 rounded-md text-sm font-medium bg-emerald-600 text-white';
                companyBtn.className = 'px-4 py-2 rounded-md text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300';
            } else {
                labourBtn.className = 'px-4 py-2 rounded-md text-sm font-medium bg-gray-200 text-gray-700 hover:bg-gray-300';
                companyBtn.className = 'px-4 py-2 rounded-md text-sm font-medium bg-emerald-600 text-white';
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleUserType('{{ request("type", "labour") }}');

            // Add form submission debugging
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                console.log('Form submitted');
                console.log('Form data:');
                const formData = new FormData(form);
                for (let [key, value] of formData.entries()) {
                    console.log(key + ': ' + value);
                }
            });
        });
    </script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="mx-auto h-16 w-16 bg-emerald-600 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-plus text-white text-2xl"></i>
                </div>
                <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                    Create your account
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    Join the Labour Management System platform
                </p>
            </div>

            <!-- User Type Selector -->
            <div class="bg-white py-4 px-6 rounded-lg shadow-sm border">
                <div class="flex justify-center space-x-4">
                    <button type="button" onclick="toggleUserType('labour')"
                        class="px-4 py-2 rounded-md text-sm font-medium {{ request('type', 'labour') === 'labour' ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                        <i class="fas fa-user mr-2"></i>Labour Registration
                    </button>
                    <button type="button" onclick="toggleUserType('company')"
                        class="px-4 py-2 rounded-md text-sm font-medium {{ request('type') === 'company' ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
                        <i class="fas fa-building mr-2"></i>Company Registration
                    </button>
                </div>
            </div>

            <!-- Registration Form -->
            <form class="mt-8 space-y-6 bg-white py-8 px-6 rounded-lg shadow-sm border" action="{{ route('register') }}" method="POST">
                @csrf

                <!-- User Type Hidden Field -->
                <input type="hidden" name="user_type" value="{{ request('type', 'labour') }}">

                <!-- Personal Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">
                            Full Name <span class="text-red-500">*</span>
                        </label>
                        <div class="mt-1 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-user text-gray-400"></i>
                            </div>
                            <input id="name" name="name" type="text" required
                                value="{{ old('name') }}"
                                class="appearance-none block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('name') border-red-300 @enderror">
                        </div>
                        @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">
                            Email Address <span class="text-red-500">*</span>
                        </label>
                        <div class="mt-1 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-envelope text-gray-400"></i>
                            </div>
                            <input id="email" name="email" type="email" required
                                value="{{ old('email') }}"
                                class="appearance-none block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('email') border-red-300 @enderror">
                        </div>
                        @error('email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Phone -->
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700">
                            Phone Number <span class="text-red-500">*</span>
                        </label>
                        <div class="mt-1 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-phone text-gray-400"></i>
                            </div>
                            <input id="phone" name="phone" type="tel" required
                                value="{{ old('phone') }}"
                                class="appearance-none block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('phone') border-red-300 @enderror">
                        </div>
                        @error('phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">
                            Password <span class="text-red-500">*</span>
                        </label>
                        <div class="mt-1 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-gray-400"></i>
                            </div>
                            <input id="password" name="password" type="password" required
                                class="appearance-none block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('password') border-red-300 @enderror">
                        </div>
                        @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Confirm Password -->
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700">
                        Confirm Password <span class="text-red-500">*</span>
                    </label>
                    <div class="mt-1 relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-gray-400"></i>
                        </div>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                            class="appearance-none block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('password_confirmation') border-red-300 @enderror">
                    </div>
                    @error('password_confirmation')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Labour Specific Fields -->
                @if(request('type') !== 'company')
                <div id="labour-fields">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Labour Information</h3>

                    <!-- Address Information - MOVED UP for better UX -->
                    <div class="mt-6">
                        <h4 class="text-md font-medium text-gray-900 mb-4">Address Information</h4>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Address -->
                            <div class="md:col-span-3">
                                <label for="labour_address" class="block text-sm font-medium text-gray-700">
                                    Full Address <span class="text-red-500">*</span>
                                </label>
                                <textarea id="labour_address" name="labour_address" rows="3" required
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('labour_address') border-red-300 @enderror">{{ old('address') }}</textarea>
                                @error('labour_address')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- City -->
                            <div>
                                <label for="labour_city" class="block text-sm font-medium text-gray-700">
                                    City <span class="text-red-500">*</span>
                                </label>
                                <input id="labour_city" name="labour_city" type="text" required
                                    value="{{ old('city') }}"
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('labour_city') border-red-300 @enderror">
                                @error('labour_city')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- State -->
                            <div>
                                <label for="labour_state" class="block text-sm font-medium text-gray-700">
                                    State <span class="text-red-500">*</span>
                                </label>
                                <input id="labour_state" name="labour_state" type="text" required
                                    value="{{ old('state') }}"
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('labour_state') border-red-300 @enderror">
                                @error('labour_state')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- PIN Code -->
                            <div>
                                <label for="labour_pincode" class="block text-sm font-medium text-gray-700">
                                    PIN Code <span class="text-red-500">*</span>
                                </label>
                                <input id="labour_pincode" name="labour_pincode" type="text" required maxlength="10"
                                    value="{{ old('pincode') }}"
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('labour_pincode') border-red-300 @enderror">
                                @error('labour_pincode')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Date of Birth -->
                        <div>
                            <label for="date_of_birth" class="block text-sm font-medium text-gray-700">
                                Date of Birth <span class="text-red-500">*</span>
                            </label>
                            <input id="date_of_birth" name="date_of_birth" type="date" required
                                value="{{ old('date_of_birth') }}"
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('date_of_birth') border-red-300 @enderror">
                            @error('date_of_birth')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Aadhaar Number -->
                        <div>
                            <label for="aadhaar_number" class="block text-sm font-medium text-gray-700">
                                Aadhaar Number
                            </label>
                            <input id="aadhaar_number" name="aadhaar_number" type="text" maxlength="12"
                                value="{{ old('aadhaar_number') }}"
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('aadhaar_number') border-red-300 @enderror">
                            @error('aadhaar_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <!-- PAN Number -->
                        <div>
                            <label for="labour_pan_number" class="block text-sm font-medium text-gray-700">
                                PAN Number
                            </label>
                            <input id="labour_pan_number" name="pan_number" type="text" maxlength="10"
                                value="{{ old('pan_number') }}"
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('pan_number') border-red-300 @enderror">
                            @error('pan_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Daily Wage Rate -->
                        <div>
                            <label for="daily_wage_rate" class="block text-sm font-medium text-gray-700">
                                Daily Wage Rate (₹)
                            </label>
                            <input id="daily_wage_rate" name="daily_wage_rate" type="number" step="0.01" min="0"
                                value="{{ old('daily_wage_rate') }}"
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('daily_wage_rate') border-red-300 @enderror">
                            @error('daily_wage_rate')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>



                    <!-- Skills -->
                    <div class="mt-6">
                        <label for="skills" class="block text-sm font-medium text-gray-700">
                            Skills (Optional)
                        </label>
                        <select id="skills" name="skills[]" multiple
                            class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                            <option value="construction" {{ in_array('construction', old('skills', [])) ? 'selected' : '' }}>Construction</option>
                            <option value="plumbing" {{ in_array('plumbing', old('skills', [])) ? 'selected' : '' }}>Plumbing</option>
                            <option value="electrical" {{ in_array('electrical', old('skills', [])) ? 'selected' : '' }}>Electrical</option>
                            <option value="painting" {{ in_array('painting', old('skills', [])) ? 'selected' : '' }}>Painting</option>
                            <option value="carpentry" {{ in_array('carpentry', old('skills', [])) ? 'selected' : '' }}>Carpentry</option>
                            <option value="welding" {{ in_array('welding', old('skills', [])) ? 'selected' : '' }}>Welding</option>
                            <option value="masonry" {{ in_array('masonry', old('skills', [])) ? 'selected' : '' }}>Masonry</option>
                            <option value="landscaping" {{ in_array('landscaping', old('skills', [])) ? 'selected' : '' }}>Landscaping</option>
                        </select>
                        <p class="mt-1 text-sm text-gray-500">Hold Ctrl (Cmd on Mac) to select multiple skills</p>
                        @error('skills')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Experience -->
                    <div class="mt-6">
                        <label for="experience" class="block text-sm font-medium text-gray-700">
                            Years of Experience (Optional)
                        </label>
                        <input id="experience" name="experience" type="number" min="0" max="50"
                            value="{{ old('experience') }}"
                            class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('experience') border-red-300 @enderror">
                        @error('experience')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                @endif

                <!-- Company Specific Fields -->
                @if(request('type') === 'company')
                <div id="company-fields">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Company Information</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Company Name -->
                        <div>
                            <label for="company_name" class="block text-sm font-medium text-gray-700">
                                Company Name <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1 relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-building text-gray-400"></i>
                                </div>
                                <input id="company_name" name="company_name" type="text" required
                                    value="{{ old('company_name') }}"
                                    class="appearance-none block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('company_name') border-red-300 @enderror">
                            </div>
                            @error('company_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Industry -->
                        <div>
                            <label for="industry" class="block text-sm font-medium text-gray-700">
                                Industry <span class="text-red-500">*</span>
                            </label>
                            <select id="industry" name="industry" required
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('industry') border-red-300 @enderror">
                                <option value="">Select Industry</option>
                                <option value="construction" {{ old('industry') === 'construction' ? 'selected' : '' }}>Construction</option>
                                <option value="manufacturing" {{ old('industry') === 'manufacturing' ? 'selected' : '' }}>Manufacturing</option>
                                <option value="retail" {{ old('industry') === 'retail' ? 'selected' : '' }}>Retail</option>
                                <option value="hospitality" {{ old('industry') === 'hospitality' ? 'selected' : '' }}>Hospitality</option>
                                <option value="technology" {{ old('industry') === 'technology' ? 'selected' : '' }}>Technology</option>
                                <option value="healthcare" {{ old('industry') === 'healthcare' ? 'selected' : '' }}>Healthcare</option>
                                <option value="education" {{ old('industry') === 'education' ? 'selected' : '' }}>Education</option>
                                <option value="other" {{ old('industry') === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('industry')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <!-- GST Number -->
                        <div>
                            <label for="gst_number" class="block text-sm font-medium text-gray-700">
                                GST Number
                            </label>
                            <input id="gst_number" name="gst_number" type="text" maxlength="15"
                                value="{{ old('gst_number') }}"
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('gst_number') border-red-300 @enderror">
                            @error('gst_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- PAN Number -->
                        <div>
                            <label for="company_pan_number" class="block text-sm font-medium text-gray-700">
                                Company PAN Number
                            </label>
                            <input id="company_pan_number" name="pan_number" type="text" maxlength="10"
                                value="{{ old('pan_number') }}"
                                class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('pan_number') border-red-300 @enderror">
                            @error('pan_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Company Address -->
                    <div class="mt-6">
                        <h4 class="text-md font-medium text-gray-900 mb-4">Company Address</h4>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Address -->
                            <div class="md:col-span-3">
                                <label for="company_address" class="block text-sm font-medium text-gray-700">
                                    Full Address <span class="text-red-500">*</span>
                                </label>
                                <textarea id="company_address" name="address" rows="3" required
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('address') border-red-300 @enderror">{{ old('address') }}</textarea>
                                @error('address')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- City -->
                            <div>
                                <label for="company_city" class="block text-sm font-medium text-gray-700">
                                    City <span class="text-red-500">*</span>
                                </label>
                                <input id="company_city" name="city" type="text" required
                                    value="{{ old('city') }}"
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('city') border-red-300 @enderror">
                                @error('city')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- State -->
                            <div>
                                <label for="company_state" class="block text-sm font-medium text-gray-700">
                                    State <span class="text-red-500">*</span>
                                </label>
                                <input id="company_state" name="state" type="text" required
                                    value="{{ old('state') }}"
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('state') border-red-300 @enderror">
                                @error('state')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- PIN Code -->
                            <div>
                                <label for="company_pincode" class="block text-sm font-medium text-gray-700">
                                    PIN Code <span class="text-red-500">*</span>
                                </label>
                                <input id="company_pincode" name="pincode" type="text" required maxlength="10"
                                    value="{{ old('pincode') }}"
                                    class="mt-1 appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm @error('pincode') border-red-300 @enderror">
                                @error('pincode')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Terms and Conditions -->
                <div class="flex items-center">
                    <input id="terms" name="terms" type="checkbox" required
                        class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-gray-300 rounded @error('terms') border-red-300 @enderror">
                    <label for="terms" class="ml-2 block text-sm text-gray-900">
                        I agree to the <a href="#" class="text-emerald-600 hover:text-emerald-500">Terms and Conditions</a> and <a href="#" class="text-emerald-600 hover:text-emerald-500">Privacy Policy</a>
                    </label>
                </div>
                @error('terms')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <!-- Submit Button -->
                <div>
                    <button type="submit"
                        class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition duration-150 ease-in-out">
                        <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                            <i class="fas fa-user-plus text-emerald-500 group-hover:text-emerald-400"></i>
                        </span>
                        Create {{ ucfirst(request('type', 'labour')) }} Account
                    </button>
                </div>

                <!-- Login Link -->
                <div class="text-center">
                    <span class="text-sm text-gray-600">Already have an account? </span>
                    <a href="{{ route('login', ['type' => request('type', 'labour')]) }}"
                        class="font-medium text-emerald-600 hover:text-emerald-500">
                        Sign in here
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
    <div class="fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded shadow-lg z-50">
        <div class="flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    </div>
    @endif

    @if($errors->any())
    <div class="fixed top-4 right-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded shadow-lg z-50 max-w-md">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif
</body>

</html>