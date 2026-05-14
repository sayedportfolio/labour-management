import { useState, useEffect } from 'react';
import { Save } from 'lucide-react';
import { settingsAPI } from '../services/api';
import Card from '../components/ui/Card';
import Button from '../components/ui/Button';
import Input from '../components/ui/Input';

const Settings = () => {
    const [settings, setSettings] = useState({});
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [message, setMessage] = useState({ type: '', text: '' });

    useEffect(() => {
        fetchSettings();
    }, []);

    const fetchSettings = async () => {
        try {
            setLoading(true);
            const response = await settingsAPI.list({ per_page: 100 });
            const settingsData = {};
            (response.data.data || []).forEach(setting => {
                settingsData[setting.key] = setting;
            });
            setSettings(settingsData);
        } catch (error) {
            console.error('Error fetching settings:', error);
        } finally {
            setLoading(false);
        }
    };

    const handleSave = async (key) => {
        try {
            setSaving(true);
            const setting = settings[key];
            await settingsAPI.update(setting.id, { value: setting.value });
            setMessage({ type: 'success', text: 'Setting saved successfully!' });
            setTimeout(() => setMessage({ type: '', text: '' }), 3000);
        } catch (error) {
            console.error('Error saving setting:', error);
            setMessage({ type: 'error', text: 'Failed to save setting' });
        } finally {
            setSaving(false);
        }
    };

    const handleChange = (key, value) => {
        setSettings({
            ...settings,
            [key]: {
                ...settings[key],
                value,
            },
        });
    };

    if (loading) {
        return (
            <div className="flex items-center justify-center h-64">
                <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
            </div>
        );
    }

    const appSettings = Object.keys(settings).filter(key =>
        key.startsWith('app_') || key.startsWith('site_')
    );

    return (
        <div className="space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900">Settings</h1>
                    <p className="text-gray-500 mt-1">Manage system settings and configurations</p>
                </div>
            </div>

            {message.text && (
                <div className={`p-4 rounded-lg ${message.type === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'}`}>
                    {message.text}
                </div>
            )}

            {/* App Settings */}
            <Card title="Application Settings">
                <div className="space-y-4">
                    {appSettings.length > 0 ? (
                        appSettings.map(key => (
                            <div key={key} className="flex items-start gap-4 pb-4 border-b border-gray-100 last:border-0">
                                <div className="flex-1">
                                    <label className="block text-sm font-medium text-gray-700 mb-1">
                                        {settings[key]?.key?.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}
                                    </label>
                                    <p className="text-xs text-gray-500 mb-2">
                                        {settings[key]?.description || 'No description'}
                                    </p>
                                    <Input
                                        value={settings[key]?.value || ''}
                                        onChange={(e) => handleChange(key, e.target.value)}
                                        className="max-w-lg"
                                    />
                                </div>
                                <Button
                                    onClick={() => handleSave(key)}
                                    loading={saving}
                                    className="mt-6"
                                >
                                    <Save className="w-4 h-4" />
                                    Save
                                </Button>
                            </div>
                        ))
                    ) : (
                        <p className="text-gray-500 text-center py-4">No application settings found</p>
                    )}
                </div>
            </Card>

            {/* System Info */}
            <Card title="System Information">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <p className="text-sm text-gray-500">Application Name</p>
                        <p className="font-medium">Labour Management System</p>
                    </div>
                    <div>
                        <p className="text-sm text-gray-500">Version</p>
                        <p className="font-medium">1.0.0</p>
                    </div>
                    <div>
                        <p className="text-sm text-gray-500">Environment</p>
                        <p className="font-medium">Production</p>
                    </div>
                    <div>
                        <p className="text-sm text-gray-500">PHP Version</p>
                        <p className="font-medium">8.2+</p>
                    </div>
                </div>
            </Card>
        </div>
    );
};

export default Settings;
