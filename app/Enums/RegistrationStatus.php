<?php
namespace App\Enums;
enum RegistrationStatus: string { case Confirmed='confirmed'; case Waitlisted='waitlisted'; case Cancelled='cancelled'; }
