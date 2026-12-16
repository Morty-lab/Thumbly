import { createBrowserRouter } from 'react-router-dom';
import AppLayout from './layouts/AppLayout';
import NewAnalysis from './pages/NewAnalysis';
import AnalysisView from './pages/AnalysisView';
import Library from './pages/Library';
import Settings from './pages/Settings';
import NotFound from './pages/NotFound';

export const router = createBrowserRouter([
    {
        element: <AppLayout />,
        children: [
            { index: true, element: <NewAnalysis /> },
            { path: 'analyses/:id', element: <AnalysisView /> },
            { path: 'library', element: <Library /> },
            { path: 'settings', element: <Settings /> },
            { path: '*', element: <NotFound /> },
        ],
    },
]);
