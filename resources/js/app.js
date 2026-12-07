import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import apiAction from './components/api-action';
import apiForm from './components/api-form';
import flashToast from './components/flash-toast';

Alpine.data('apiAction', apiAction);
Alpine.data('apiForm', apiForm);
Alpine.data('flashToast', flashToast);

Livewire.start();
