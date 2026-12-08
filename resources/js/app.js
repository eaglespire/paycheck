import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import apiAction from './components/api-action';
import apiForm from './components/api-form';
import bankAccountNameCheck from './components/bank-account-name-check';
import flashToast from './components/flash-toast';

Alpine.data('apiAction', apiAction);
Alpine.data('apiForm', apiForm);
Alpine.data('bankAccountNameCheck', bankAccountNameCheck);
Alpine.data('flashToast', flashToast);

Livewire.start();
