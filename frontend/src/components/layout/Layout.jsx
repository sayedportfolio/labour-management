import { useState } from 'react';
import Sidebar from './Sidebar';
import Navbar from './Navbar';

const Layout = ({ children }) => {
    const [sidebarOpen, setSidebarOpen] = useState(false);

    return (
        <div className="h-screen flex flex-col overflow-hidden">
            {/* Fixed Header */}
            <div className="fixed top-0 right-0 left-0 lg:left-64 z-50 h-16 bg-white/85 backdrop-blur-md border-b border-slate-200/80">
                <Navbar onMenuClick={() => setSidebarOpen(true)} />
            </div>

            {/* Sidebar */}
            <Sidebar isOpen={sidebarOpen} onClose={() => setSidebarOpen(false)} />

            {/* Main Content Area */}
            <div className="lg:ml-64 flex flex-col h-full pt-16">
                {/* Scrollable Content */}
                <main className="flex-1 overflow-y-auto no-scrollbar p-4 lg:p-7">
                    {children}
                </main>
            </div>
        </div>
    );
};

export default Layout;
