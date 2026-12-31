<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use DomainException;

/** Something that may not be done now. Its message is the name of a text in lang/. */
class Refused extends DomainException {}
