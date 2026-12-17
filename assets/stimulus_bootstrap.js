import { startStimulusApp } from '@symfony/stimulus-bundle';
import ArtistDropdownController from './controllers/artist_dropdown_controller.js';
import UserDropdownController from './controllers/user_dropdown_controller.js';

const app = startStimulusApp();
app.register('artist-dropdown', ArtistDropdownController);
app.register('user-dropdown', UserDropdownController);
