import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import apiForm from './components/api-form';

Alpine.data('apiForm', apiForm);

Livewire.start();
