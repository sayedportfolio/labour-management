import { useEffect, useState } from 'react';
import Card from '../../components/ui/Card';
import Table from '../../components/ui/Table';
import Button from '../../components/ui/Button';
import Input from '../../components/ui/Input';
import { companyDocumentsAPI } from '../../services/api';
import { useToast } from '../../context/ToastContext';

const CompanyDocuments = () => {
    const { success } = useToast();
    const [loading, setLoading] = useState(true);
    const [uploading, setUploading] = useState(false);
    const [rows, setRows] = useState([]);
    const [form, setForm] = useState({ document_type: '', document_number: '', issue_date: '', expiry_date: '', status: 'active', file: null });

    const load = async () => {
        setLoading(true);
        try {
            const response = await companyDocumentsAPI.list({ per_page: 100 });
            setRows(response.data?.data || []);
        } catch (error) {
            console.error('Failed to load documents', error);
            setRows([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        load();
    }, []);

    const upload = async (e) => {
        e.preventDefault();
        if (!form.file) return;

        const data = new FormData();
        data.append('document_type', form.document_type);
        data.append('document_number', form.document_number);
        data.append('issue_date', form.issue_date);
        data.append('expiry_date', form.expiry_date);
        data.append('status', form.status);
        data.append('file', form.file);

        setUploading(true);
        try {
            await companyDocumentsAPI.create(data);
            success('Document uploaded successfully.');
            setForm({ document_type: '', document_number: '', issue_date: '', expiry_date: '', status: 'active', file: null });
            load();
        } catch (error) {
            console.error('Failed to upload document', error);
        } finally {
            setUploading(false);
        }
    };

    const onDownload = async (id, fileName) => {
        try {
            const response = await companyDocumentsAPI.download(id);
            const blob = new Blob([response.data]);
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = fileName || `company-document-${id}`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (error) {
            console.error('Failed to download document', error);
        }
    };

    const columns = [
        { header: 'Type', accessor: 'document_type' },
        { header: 'Number', accessor: 'document_number' },
        { header: 'Issue Date', accessor: 'issue_date' },
        { header: 'Expiry Date', accessor: 'expiry_date' },
        { header: 'Status', accessor: 'status' },
        {
            header: 'Actions',
            className: 'text-right',
            render: (row) => (
                <div className="flex justify-end gap-2">
                    <button className="px-2 py-1 rounded-md bg-primary-50 text-primary-700 text-xs" onClick={() => onDownload(row.id, row.file_name)}>Download</button>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-6">
            <div>
                <h1 className="text-2xl font-bold text-slate-900">Company Documents</h1>
                <p className="text-slate-500 mt-1">Upload and manage compliance documents.</p>
            </div>

            <Card title="Upload Document">
                <form onSubmit={upload} className="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <Input label="Document Type" value={form.document_type} onChange={(e) => setForm({ ...form, document_type: e.target.value })} required />
                    <Input label="Document Number" value={form.document_number} onChange={(e) => setForm({ ...form, document_number: e.target.value })} required />
                    <div className="space-y-1">
                        <label className="text-sm font-medium text-slate-700">Status</label>
                        <select className="input" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
                            <option value="active">Active</option>
                            <option value="expired">Expired</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <Input type="date" label="Issue Date" value={form.issue_date} onChange={(e) => setForm({ ...form, issue_date: e.target.value })} />
                    <Input type="date" label="Expiry Date" value={form.expiry_date} onChange={(e) => setForm({ ...form, expiry_date: e.target.value })} />
                    <div className="space-y-1">
                        <label className="text-sm font-medium text-slate-700">File</label>
                        <input type="file" className="input" onChange={(e) => setForm({ ...form, file: e.target.files?.[0] || null })} required />
                    </div>
                    <div className="md:col-span-3 flex justify-end">
                        <Button type="submit" loading={uploading}>Upload</Button>
                    </div>
                </form>
            </Card>

            <Card>
                <Table columns={columns} data={rows} loading={loading} emptyMessage="No documents found" />
            </Card>
        </div>
    );
};

export default CompanyDocuments;
