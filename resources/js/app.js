import { Alpine, Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';
import apiAction from './components/api-action';
import apiForm from './components/api-form';
import bankAccountNameCheck from './components/bank-account-name-check';
import flashToast from './components/flash-toast';
import statementRows from './components/statement-rows';
import statementWatcher from './components/statement-watcher';
import { themeSwitcher } from './theme';

Alpine.data('apiAction', apiAction);
Alpine.data('apiForm', apiForm);
Alpine.data('bankAccountNameCheck', bankAccountNameCheck);
Alpine.data('flashToast', flashToast);
Alpine.data('statementRows', statementRows);
Alpine.data('statementWatcher', statementWatcher);
Alpine.data('themeSwitcher', themeSwitcher);

Livewire.start();
